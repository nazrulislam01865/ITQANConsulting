<?php

namespace App\Support;

/** This website's own outside APIs, by their key in config/integrations.php. */
final class ApiKeys
{
    public const RECAPTCHA = 'google_recaptcha';
    public const EMAIL = 'e2a_email';
    public const SPAM_REPUTATION = 'stopforumspam';
}
