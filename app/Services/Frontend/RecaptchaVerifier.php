<?php

namespace App\Services\Frontend;

use Itqan\ApiGateway\Models\ApiIntegration;
use Itqan\ApiGateway\ApiCallException;
use Itqan\ApiGateway\ApiClient;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;

/**
 * Google reCAPTCHA v2 check for the contact form (docs/API_STANDARD_RECAPTCHA.md).
 *
 * The call goes through ApiClient, so it has time limits, one quick retry,
 * a call log with a tracking ID, the circuit breaker and alerts.
 * It fails closed: if the check cannot be done, the form is not accepted.
 */
class RecaptchaVerifier
{
    /** Google error codes that mean our own setup is wrong, not the visitor. */
    private const SETUP_ERRORS = ['missing-input-secret', 'invalid-input-secret'];

    public function __construct(private readonly ApiClient $client)
    {
    }

    public function isEnabled(): bool
    {
        return (bool) config('itqan_contact.captcha.enabled', false);
    }

    public function verify(?string $token, ?string $ipAddress = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        if (trim((string) config('itqan_contact.captcha.site_key')) === ''
            || trim((string) config('itqan_contact.captcha.secret_key')) === '') {
            Log::error('Contact form reCAPTCHA is enabled but its keys are not configured.');

            return false;
        }

        $token = trim((string) $token);
        if ($token === '') {
            return false;
        }

        try {
            $result = $this->check($token, $ipAddress, 'verify');
        } catch (ApiCallException $e) {
            Log::warning('Contact form reCAPTCHA check could not be done, so the form was not accepted.', [
                'category' => $e->category,
                'correlation_id' => $e->correlationId,
            ]);

            return false;
        }

        if (! (bool) ($result['success'] ?? false)) {
            Log::notice('Contact form reCAPTCHA said no.', ['error_codes' => $result['error-codes'] ?? []]);

            return false;
        }

        // One hostname, or several separated by commas (for example itqanconsulting.com,www.itqanconsulting.com).
        $expectedHostnames = array_values(array_filter(array_map(
            static fn (string $host): string => strtolower(trim($host)),
            explode(',', (string) config('itqan_contact.captcha.expected_hostname')),
        )));
        if ($expectedHostnames !== [] && ! in_array(strtolower(trim((string) ($result['hostname'] ?? ''))), $expectedHostnames, true)) {
            Log::warning('Contact form reCAPTCHA hostname did not match.', [
                'expected' => implode(', ', $expectedHostnames),
                'actual' => (string) ($result['hostname'] ?? ''),
            ]);

            return false;
        }

        return true;
    }

    /**
     * Connection test for the admin panel: sends a dummy answer. Google then
     * says "invalid answer", which proves the address and secret key work.
     *
     * @return array{ok:bool,message:string}
     */
    public function testConnection(): array
    {
        if (trim((string) config('itqan_contact.captcha.secret_key')) === '') {
            return ['ok' => false, 'message' => 'RECAPTCHA_SECRET_KEY is not set in .env.'];
        }

        try {
            $result = $this->check('connection-test', null, 'connection_test', false);
        } catch (ApiCallException $e) {
            return ['ok' => false, 'message' => ApiCallException::label($e->category) . ': ' . $e->getMessage()];
        }

        $codes = (array) ($result['error-codes'] ?? []);

        return ['ok' => true, 'message' => 'Google answered and accepted the secret key' . ($codes !== [] ? ' (test answer refused as expected: ' . implode(', ', $codes) . ').' : '.')];
    }

    /** @return array<string,mixed> */
    private function check(string $token, ?string $ipAddress, string $operation, bool $guard = true): array
    {
        $secret = (string) config('itqan_contact.captcha.secret_key');

        $call = $this->client->send(\App\Support\ApiKeys::RECAPTCHA, [
            'operation' => $operation,
            'method' => 'POST',
            'url' => (string) config('itqan_contact.captcha.verify_url'),
            'token' => $secret,
            'bearer' => false,
            'body' => 'form',
            'guard' => $guard,
            'payload' => array_filter([
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ipAddress,
            ], static fn ($value): bool => $value !== null && $value !== ''),
            'validate' => static function (Response $response): array {
                $data = $response->json();

                if (! is_array($data) || ! array_key_exists('success', $data)) {
                    throw new ApiCallException('Google sent an answer without a "success" field.', ApiCallException::INVALID_RESPONSE);
                }

                // A wrong secret key is our problem: it is logged and alerted, not blamed on the visitor.
                if (array_intersect((array) ($data['error-codes'] ?? []), self::SETUP_ERRORS) !== []) {
                    throw new ApiCallException('Google did not accept the secret key (RECAPTCHA_SECRET_KEY).', ApiCallException::AUTH, false, null, $response->status());
                }

                return $data;
            },
        ]);

        return $call['data'];
    }
}
