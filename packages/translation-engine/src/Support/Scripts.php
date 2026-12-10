<?php

namespace Itqan\TranslationEngine\Support;

/**
 * Facts about writing systems (ISO 15924 codes) that the engine needs:
 * the direction, whether letters have capitals, the letters a real
 * translation must contain, the digits, and a rough token count.
 * Direction follows the script, not the language (W3C guidance).
 */
final class Scripts
{
    /** Scripts written right to left. */
    private const RTL = ['Arab', 'Hebr', 'Syrc', 'Thaa', 'Nkoo', 'Adlm', 'Rohg'];

    /** Scripts with capital letters. Every other script has none. */
    private const CASED = ['Latn', 'Cyrl', 'Grek', 'Armn', 'Copt', 'Geor'];

    /** Unicode script property of each ISO 15924 code (Jpan and Kore mix scripts). */
    private const LETTERS = [
        'Arab' => '\p{Arabic}', 'Beng' => '\p{Bengali}', 'Cyrl' => '\p{Cyrillic}', 'Deva' => '\p{Devanagari}',
        'Ethi' => '\p{Ethiopic}', 'Geor' => '\p{Georgian}', 'Armn' => '\p{Armenian}', 'Grek' => '\p{Greek}',
        'Gujr' => '\p{Gujarati}', 'Guru' => '\p{Gurmukhi}', 'Hans' => '\p{Han}', 'Hant' => '\p{Han}',
        'Hebr' => '\p{Hebrew}', 'Jpan' => '\p{Han}\p{Hiragana}\p{Katakana}', 'Khmr' => '\p{Khmer}',
        'Knda' => '\p{Kannada}', 'Kore' => '\p{Hangul}', 'Laoo' => '\p{Lao}', 'Mlym' => '\p{Malayalam}',
        'Mymr' => '\p{Myanmar}', 'Orya' => '\p{Oriya}', 'Sinh' => '\p{Sinhala}', 'Taml' => '\p{Tamil}',
        'Telu' => '\p{Telugu}', 'Thai' => '\p{Thai}', 'Tibt' => '\p{Tibetan}',
    ];

    /** The digits 0-9 of each CLDR numbering system that is not 0-9. */
    private const DIGITS = [
        'arab' => ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
        'arabext' => ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        'beng' => ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'],
        'deva' => ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'],
        'mymr' => ['၀', '၁', '၂', '၃', '၄', '၅', '၆', '၇', '၈', '၉'],
        'thai' => ['๐', '๑', '๒', '๓', '๔', '๕', '๖', '๗', '๘', '๙'],
        'tamldec' => ['௦', '௧', '௨', '௩', '௪', '௫', '௬', '௭', '௮', '௯'],
    ];

    /** Rough output tokens per English input token (scripts outside Latin take more). */
    private const TOKEN_RATIO = ['Latn' => 1.3, 'Hans' => 1.3, 'Hant' => 1.3, 'Jpan' => 1.5, 'Kore' => 1.6, 'Cyrl' => 1.8, 'Grek' => 1.9, 'Arab' => 1.8, 'Hebr' => 1.7, 'Beng' => 2.5, 'Deva' => 2.5];

    public static function direction(?string $script): string
    {
        return in_array($script, self::RTL, true) ? 'rtl' : 'ltr';
    }

    public static function caseless(?string $script): bool
    {
        return $script !== null && $script !== '' && ! in_array($script, self::CASED, true);
    }

    /** Pattern for letters of the script, or null when a translation cannot be told from English by its letters (Latin). */
    public static function lettersPattern(?string $script): ?string
    {
        return isset(self::LETTERS[$script]) ? '/[' . self::LETTERS[$script] . ']/u' : null;
    }

    /** @return list<string>|null the ten digits, or null for 0-9 */
    public static function digits(?string $numbering): ?array
    {
        return self::DIGITS[$numbering] ?? null;
    }

    /** @return array<string,list<string>> */
    public static function allDigits(): array
    {
        return self::DIGITS;
    }

    /** @return list<string> numbering systems an admin can choose */
    public static function numberingSystems(): array
    {
        return ['latn', ...array_keys(self::DIGITS)];
    }

    public static function tokenRatio(?string $script): float
    {
        return self::TOKEN_RATIO[$script] ?? 2.0;
    }

    /** @return list<string> */
    public static function known(): array
    {
        return array_values(array_unique([...self::CASED, ...array_keys(self::LETTERS), ...self::RTL]));
    }
}
