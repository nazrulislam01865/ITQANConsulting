<?php

namespace App\Services\Frontend;

use App\Models\ContactSubmission;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Decides whether a contact message looks like spam, on top of the reCAPTCHA
 * check (which paid CAPTCHA-solving services can pass).
 *
 * Strong signals flag a message by themselves (a filled hidden trap field,
 * link tags such as [url=...] or <a href>, the same long message sent before,
 * a sender on the StopForumSpam list: see SpamReputation).
 * Weaker signals add points and a message is flagged at two points or more
 * (sent faster than a person can type, a disposable email address, links in
 * the name field, one link in the message, the same sender many times a day).
 *
 * A flagged message is saved with status "spam" and the reason, never emailed,
 * and the visitor still sees the normal thank-you, so bots learn nothing.
 */
class ContactSpamGuard
{
    public function __construct(private readonly SpamReputation $reputation)
    {
    }

    /** Hidden field real visitors never see, so only bots fill it. */
    public const TRAP = 'trap_url';

    /** Hidden field holding when the form was shown (encrypted). */
    public const STARTED = 'form_started';

    private const FLAG_AT = 2;

    public static function enabled(): bool
    {
        return (bool) config('itqan_contact.spam.enabled', true);
    }

    /** Value for the hidden "when was the form shown" field. */
    public static function startToken(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    /**
     * Why the message looks like spam, or null when it looks fine.
     *
     * @param array<string,mixed> $data the validated form fields
     * @param bool $live true for a message arriving now (also checks the trap
     *                   field, the timer and earlier messages); false when only
     *                   the words of an older message are checked
     * @param string|null $ip the sender's IP; with the email it is looked up on
     *                   the StopForumSpam list (also for older messages)
     */
    public function inspect(array $data, bool $live = true, ?string $trap = null, ?string $startedToken = null, ?int $ignoreId = null, ?string $ip = null): ?string
    {
        $name = (string) ($data['name'] ?? '');
        $company = (string) ($data['company'] ?? $data['company_name'] ?? '');
        $phone = (string) ($data['phone'] ?? '');
        $need = (string) ($data['need'] ?? '');
        $message = (string) ($data['message'] ?? '');
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $all = $name . "\n" . $company . "\n" . $phone . "\n" . $need . "\n" . $message;

        // Strong signals: flagged on their own.
        if ($live && trim((string) $trap) !== '') {
            return 'A hidden field that visitors cannot see was filled in (a bot).';
        }

        if (preg_match('~\[/?\s*(?:url|link|img|iframe)\b[^\]]*\]~i', $all)) {
            return 'The message contains link tags such as [url=...] (typical of link spam).';
        }

        if (preg_match('~<\s*/?\s*(?:a|script|iframe|img)\b~i', $all)) {
            return 'The message contains HTML links or code.';
        }

        if ($live && mb_strlen(trim($message)) >= 40) {
            $same = ContactSubmission::query()
                ->where('message', $message)
                ->where('created_at', '>=', now()->subDays(7))
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();

            if ($same) {
                return 'The same message was already sent in the last 7 days.';
            }
        }

        // Who is sending: a known spam domain, address or IP elsewhere on the web.
        $reputation = $this->reputation->check($email, $ip);
        if ($reputation['strong'] !== null) {
            return ucfirst($reputation['strong']) . '.';
        }

        // Weaker signals: they add up.
        $points = 0;
        $reasons = [];

        if ($reputation['weak'] !== null) {
            $points += 1;
            $reasons[] = $reputation['weak'];
        }

        $linksInMessage = preg_match_all('~(?:https?://|www\.)\S+~iu', $message);
        if ($linksInMessage >= 3) {
            $points += 2;
            $reasons[] = 'many links in the message';
        } elseif ($linksInMessage >= 1) {
            $points += 1;
            $reasons[] = 'a link in the message';
        }

        if (preg_match('~(?:https?://|www\.)\S+~iu', $name . ' ' . $company . ' ' . $phone . ' ' . $need)) {
            $points += 2;
            $reasons[] = 'a web address in the name, company or phone field';
        }

        // Sales pitches that bots send to every contact form (SEO, backlinks,
        // crypto, loans...). One phrase alone is not enough: a real client may
        // ask about SEO. Two different ones count as much as a strong signal.
        $phrases = $this->spamPhrases($all);
        if (count($phrases) >= 2) {
            $points += 2;
            $reasons[] = 'typical spam phrases ("' . implode('", "', array_slice($phrases, 0, 3)) . '")';
        } elseif (count($phrases) === 1) {
            $points += 1;
            $reasons[] = 'a typical spam phrase ("' . $phrases[0] . '")';
        }

        // The site is in English, Bangla and Chinese. A message written mostly in
        // another script (Cyrillic, for example) is almost always mass spam.
        if ($this->mostlyForeignScript($message)) {
            $points += 1;
            $reasons[] = 'the message is mostly in a script the website does not use';
        }

        // Random letters as a name ("hFgTkWqLz") are generated by bots.
        if ($this->randomName($name)) {
            $points += 1;
            $reasons[] = 'the name looks like random letters';
        }

        $domain = str_contains($email, '@') ? substr(strrchr($email, '@'), 1) : '';
        if ($domain !== '' && $this->blockedDomain($domain)) {
            $points += 2;
            $reasons[] = 'a disposable email address (' . $domain . ')';
        }

        if ($live) {
            $seconds = $this->secondsSinceShown($startedToken);

            if ($seconds === null) {
                $points += 1;
                $reasons[] = 'the form was not opened first';
            } elseif ($seconds < (int) config('itqan_contact.spam.min_seconds', 3)) {
                $points += 2;
                $reasons[] = 'sent within ' . max(0, $seconds) . ' seconds of opening the form';
            }

            if ($email !== '') {
                $sent = ContactSubmission::query()
                    ->where('email', $email)
                    ->where('created_at', '>=', now()->subDay())
                    ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                    ->count();

                if ($sent >= 3) {
                    $points += 2;
                    $reasons[] = 'the same email address sent ' . $sent . ' messages in a day';
                }
            }
        }

        return $points >= self::FLAG_AT ? ucfirst(implode('; ', $reasons)) . '.' : null;
    }

    /** Seconds since the form was shown, or null when the field is missing or not ours. */
    private function secondsSinceShown(?string $token): ?int
    {
        if (trim((string) $token) === '') {
            return null;
        }

        try {
            $shown = (int) Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        return $shown > 0 ? max(0, now()->timestamp - $shown) : null;
    }

    /** @return list<string> the different spam phrases found (config itqan_contact.spam.phrases) */
    private function spamPhrases(string $text): array
    {
        $text = mb_strtolower($text);
        $found = [];

        foreach ((array) config('itqan_contact.spam.phrases', []) as $phrase) {
            $phrase = mb_strtolower(trim((string) $phrase));

            if ($phrase !== '' && preg_match('~(?<![\p{L}\p{N}])' . preg_quote($phrase, '~') . '(?![\p{L}\p{N}])~u', $text)) {
                $found[] = $phrase;
            }
        }

        return array_values(array_unique($found));
    }

    private function mostlyForeignScript(string $text): bool
    {
        $letters = preg_match_all('~\p{L}~u', $text);
        if ($letters < 20) {
            return false;
        }

        $ours = preg_match_all('~[\p{Latin}\p{Bengali}\p{Han}]~u', $text);

        return $ours / $letters < 0.5;
    }

    private function randomName(string $name): bool
    {
        $name = trim($name);

        // One long "word" of Latin letters with no vowels in a row of 6+, or
        // capitals scattered inside it (not "McDonald" or "DeSouza").
        if (! preg_match('~^[A-Za-z]{8,}$~', $name)) {
            return false;
        }

        $innerCapitals = preg_match_all('~[A-Z]~', substr($name, 1));

        return $innerCapitals >= 3 || preg_match('~[^aeiouyAEIOUY]{6,}~', $name) === 1;
    }

    private function blockedDomain(string $domain): bool
    {
        foreach ((array) config('itqan_contact.spam.blocked_email_domains', []) as $blocked) {
            $blocked = strtolower(trim((string) $blocked));

            if ($blocked !== '' && ($domain === $blocked || str_ends_with($domain, '.' . $blocked))) {
                return true;
            }
        }

        return false;
    }
}
