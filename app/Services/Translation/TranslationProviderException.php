<?php

namespace App\Services\Translation;

use RuntimeException;

/**
 * A translator call that did not give usable text. Temporary problems
 * (time-out, rate limit, server error) are tried again later; the rest
 * (wrong key, no credit, bad answer) are marked failed straight away.
 */
class TranslationProviderException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $temporary = false,
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message);
    }
}
