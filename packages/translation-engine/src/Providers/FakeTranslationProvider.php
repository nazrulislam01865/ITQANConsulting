<?php

namespace Itqan\TranslationEngine\Providers;

use Itqan\TranslationEngine\Contracts\TranslationProvider;

/**
 * Free stand-in translator for trying the workflow. It does not translate:
 * it puts a marker such as "[Français demo]" (built from the
 * language) in front of the original text, so demo
 * text can never be mistaken for a real translation. Its results are saved
 * with provider "fake" and are never reused once a real translator is on.
 */
class FakeTranslationProvider implements TranslationProvider
{
    /** The demo marker of every language of the project (optionally leaving one out, e.g. the source). */
    public static function markers(?string $except = null): array
    {
        $catalogue = app(\Itqan\TranslationEngine\LanguageCatalogue::class);

        return \Itqan\TranslationEngine\Models\Language::query()
            ->when($except !== null, fn ($query) => $query->where('code', '!=', $except))
            ->get(['code', 'native_name'])
            ->map(fn ($language) => $catalogue->demoMarker($language->code, $language->native_name))->unique()->values()->all();
    }

    public function name(): string
    {
        return 'fake';
    }

    public function translate(array $items, string $sourceLocale, string $targetLocale, array $context = []): array
    {
        $marker = app(\Itqan\TranslationEngine\LanguageCatalogue::class)->demoMarker($targetLocale, app(\Itqan\TranslationEngine\Languages::class)->find($targetLocale)?->native_name);
        $out = [];

        foreach ($items as $item) {
            $out[$item['id']] = match ($item['format']) {
                'lines' => $this->eachLine($item['text'], function (string $line) use ($marker): string {
                    // a story line keeps its mark ("## ", "- ", "1. ", "> ") first
                    return preg_match('/^(#{2,3} |- |> |\d+\. )(.*)$/su', $line, $m)
                        ? $m[1] . $marker . ' ' . $m[2]
                        : $marker . ' ' . $line;
                }),
                'pairs' => $this->eachLine($item['text'], fn (string $line) => implode(' | ', array_map(
                    fn (string $part) => $marker . ' ' . trim($part),
                    explode('|', $line)
                ))),
                default => $marker . ' ' . $item['text'],
            };
        }

        return [
            'items' => $out,
            'usage' => ['items' => count($items), 'characters' => array_sum(array_map(fn ($i) => mb_strlen($i['text']), $items))],
            'provider' => $this->name(),
            'model' => null,
        ];
    }

    private function eachLine(string $text, callable $map): string
    {
        return implode("\n", array_map(
            fn (string $line) => trim($line) === '' ? $line : $map($line),
            explode("\n", $text)
        ));
    }
}
