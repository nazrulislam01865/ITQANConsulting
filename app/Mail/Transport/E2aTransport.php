<?php

namespace App\Mail\Transport;

use Itqan\ApiGateway\Models\ApiIntegration;
use Itqan\ApiGateway\ApiCallException;
use Itqan\ApiGateway\ApiClient;
use Illuminate\Http\Client\Response;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Sends mail through the e2a mail API (docs/API_STANDARD_EMAIL.md).
 *
 * The call goes through ApiClient: time limits, retries, a call log with a
 * tracking ID, the circuit breaker and alerts. A failure is thrown as a
 * TransportException whose message carries the tracking ID.
 */
class E2aTransport extends AbstractTransport
{
    /** e2a answers that mean the message was taken. API acceptance is not inbox delivery. */
    private const ACCEPTED = ['accepted', 'sent', 'pending_review', 'scheduled', 'review_approved'];

    /** Tracking ID of the last send (or failed send), so the caller can store it. */
    public static ?string $lastCorrelationId = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $senderEmail,
        private readonly string $apiUrl = 'https://api.e2a.dev/v1',
        private readonly int $timeout = 20,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        self::$lastCorrelationId = null;

        if ($this->apiKey === '' || ! filter_var($this->senderEmail, FILTER_VALIDATE_EMAIL)) {
            throw new TransportException('E2A API key or sender email is not configured.');
        }

        $email = $message->getOriginalMessage();
        if (! $email instanceof Email) {
            throw new TransportException('E2A requires a standard email message.');
        }

        $recipients = array_map(
            static fn (Address $address): string => $address->getAddress(),
            $email->getTo()
        );
        if ($recipients === []) {
            throw new TransportException('E2A requires an email recipient.');
        }

        $html = $email->getHtmlBody();
        $text = $email->getTextBody();
        if ($text === null || $text === '') {
            $plainHtml = preg_replace('~<(style|script)\b[^>]*>.*?</\1>~is', '', (string) $html);
            $text = trim(html_entity_decode(strip_tags((string) $plainHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $payload = [
            'to' => $recipients,
            'subject' => (string) $email->getSubject(),
            'text' => $text,
        ];

        if ($html !== null) {
            $payload['html'] = $html;
        }

        $replyTo = $email->getReplyTo();
        if ($replyTo !== []) {
            $payload['reply_to'] = count($replyTo) === 1
                ? $replyTo[0]->toString()
                : array_map(static fn (Address $address): string => $address->toString(), $replyTo);
        }

        try {
            $call = app(ApiClient::class)->send(\App\Support\ApiKeys::EMAIL, [
                'operation' => 'send_email',
                'method' => 'POST',
                'url' => rtrim($this->apiUrl, '/').'/agents/'.rawurlencode($this->senderEmail).'/messages',
                'token' => $this->apiKey,
                'payload' => $payload,
                'validate' => static function (Response $response): string {
                    $status = (string) $response->json('status');
                    if (! in_array($status, self::ACCEPTED, true)) {
                        throw new ApiCallException('e2a did not accept the message (status: '.($status !== '' ? $status : 'none').').', ApiCallException::INVALID_RESPONSE);
                    }

                    return $status;
                },
            ]);

            self::$lastCorrelationId = $call['correlation_id'];
        } catch (ApiCallException $e) {
            self::$lastCorrelationId = $e->correlationId;

            throw new TransportException('e2a: '.$e->getMessage(), 0, $e);
        }
    }

    public function __toString(): string
    {
        return 'e2a://api.e2a.dev';
    }
}
