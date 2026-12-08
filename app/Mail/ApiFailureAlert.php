<?php

namespace App\Mail;

use App\Services\Integrations\ApiCallException;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email to an API's owner about a serious problem (standard item 13). */
class ApiFailureAlert extends Mailable
{
    use Queueable;

    public function __construct(
        public string $integrationName,
        public string $category,
        public string $reason,
        public ?string $correlationId = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'ITQAN website: ' . $this->integrationName . ' needs attention (' . ApiCallException::label($this->category) . ')');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.api-failure-alert', with: [
            'label' => ApiCallException::label($this->category),
            'adminUrl' => route('admin.translations.translator'),
        ]);
    }
}
