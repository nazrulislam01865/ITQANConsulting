<?php

namespace App\Services\Translation;

/** One English field as the registry sees it right now (not yet saved). */
final class TranslatableField
{
    public function __construct(
        public readonly string $sourceType,
        public readonly string $sourceKey,
        public readonly string $field,
        public readonly string $text,
        public readonly string $contextKey,
        public readonly string $format,
        public readonly bool $active,
        public readonly string $groupKey,
        public readonly string $label,
    ) {
    }

    public function identity(): string
    {
        return $this->sourceType . ':' . $this->sourceKey . ':' . $this->field;
    }

    /** Has words to translate (not empty, not only numbers, symbols or a link). */
    public function hasWords(): bool
    {
        return self::textHasWords($this->text);
    }

    public static function textHasWords(string $text): bool
    {
        return (bool) preg_match('/\p{L}/u', strip_tags($text));
    }
}
