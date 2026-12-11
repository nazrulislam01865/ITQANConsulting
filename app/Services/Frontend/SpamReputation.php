<?php

namespace App\Services\Frontend;

use App\Support\ApiKeys;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Itqan\ApiGateway\ApiCallException;
use Itqan\ApiGateway\ApiClient;
use Throwable;

/**
 * Sender reputation: asks StopForumSpam (a free, shared list of addresses and
 * email domains that bots have used on other websites) whether this sender is
 * a known spammer. This catches polite, link-free bot messages that no word
 * rule can tell apart from a real enquiry.
 *
 * Privacy: the visitor's email address is never sent. Only its MD5 hash (to
 * match a listed address) and the domain with a placeholder name
 * ("check@domain", to match a listed throw-away domain) are sent, plus the IP.
 *
 * It fails open: if the list cannot be reached, the other checks still apply
 * and the message is not blocked for that reason. Answers are cached.
 */
class SpamReputation
{
    public function __construct(private readonly ApiClient $client)
    {
    }

    public static function enabled(): bool
    {
        return (bool) config('itqan_contact.spam.reputation.enabled', true);
    }

    /**
     * @return array{strong:?string,weak:?string} a strong reason flags the message on
     *               its own; a weak one only adds a point. Both null when the sender is clean
     *               or could not be checked.
     */
    public function check(?string $email, ?string $ip): array
    {
        $clean = ['strong' => null, 'weak' => null];
        $email = strtolower(trim((string) $email));
        $ip = trim((string) $ip);
        $domain = str_contains($email, '@') ? substr(strrchr($email, '@'), 1) : '';

        if (! self::enabled() || ($domain === '' && $ip === '')) {
            return $clean;
        }

        $query = array_filter([
            'ip' => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) ?: null,
            'emailhash' => $email !== '' ? md5($email) : null,
            'email' => $domain !== '' ? 'check@' . $domain : null,
        ]);

        if ($query === []) {
            return $clean;
        }

        try {
            $data = Cache::remember('spam-reputation:' . md5(json_encode($query)), now()->addHours(6), fn (): array => $this->lookup($query));
        } catch (ApiCallException $e) {
            Log::notice('Contact form sender reputation could not be checked; the other spam checks still apply.', ['category' => $e->category, 'correlation_id' => $e->correlationId]);

            return $clean;
        } catch (Throwable $e) {
            Log::notice('Contact form sender reputation check failed; the other spam checks still apply.', ['error' => $e->getMessage()]);

            return $clean;
        }

        return $this->verdict($data, $domain);
    }

    /** @param array<string,mixed> $data the StopForumSpam answer */
    private function verdict(array $data, string $domain): array
    {
        $ipMin = (float) config('itqan_contact.spam.reputation.ip_confidence', 60);
        $emailMin = (float) config('itqan_contact.spam.reputation.email_confidence', 30);

        $domainInfo = (array) ($data['email'] ?? []);
        if ((int) ($domainInfo['blacklisted'] ?? 0) === 1) {
            return ['strong' => 'the email domain ' . $domain . ' is on the StopForumSpam list of spam domains', 'weak' => null];
        }

        $address = (array) ($data['emailhash'] ?? []);
        if ((int) ($address['appears'] ?? 0) > 0 && (float) ($address['confidence'] ?? 0) >= $emailMin) {
            return ['strong' => 'the email address has been reported as a spammer on other websites (StopForumSpam)', 'weak' => null];
        }

        $ipInfo = (array) ($data['ip'] ?? []);
        if ((int) ($ipInfo['appears'] ?? 0) > 0 && (float) ($ipInfo['confidence'] ?? 0) >= $ipMin) {
            return ['strong' => 'the sender\'s IP address is a known spam source (StopForumSpam, ' . round((float) $ipInfo['confidence']) . '% confidence)', 'weak' => null];
        }

        if ((int) ($ipInfo['torexit'] ?? 0) === 1) {
            return ['strong' => null, 'weak' => 'sent through the Tor anonymity network'];
        }

        if ((int) ($ipInfo['appears'] ?? 0) > 0) {
            return ['strong' => null, 'weak' => 'the IP address was reported for spam before'];
        }

        return ['strong' => null, 'weak' => null];
    }

    /** @param array<string,string> $query */
    private function lookup(array $query): array
    {
        $call = $this->client->send(ApiKeys::SPAM_REPUTATION, [
            'operation' => 'check_sender',
            'method' => 'GET',
            'url' => rtrim((string) config('itqan_contact.spam.reputation.url'), '?') . '?' . http_build_query($query) . '&json&confidence',
            // No key is needed to look up; the gateway still asks for a value.
            'token' => 'none',
            'bearer' => false,
            'validate' => static function (Response $response): array {
                $data = $response->json();

                if (! is_array($data) || (int) ($data['success'] ?? 0) !== 1) {
                    throw new ApiCallException('StopForumSpam sent an answer without "success": 1.', ApiCallException::INVALID_RESPONSE);
                }

                return $data;
            },
        ]);

        return $call['data'];
    }
}
