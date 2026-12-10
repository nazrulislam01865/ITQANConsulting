<?php

namespace Itqan\TranslationEngine\Providers;

use Itqan\TranslationEngine\Contracts\TranslationProvider;

/**
 * Free stand-in translator for trying the workflow. It does not translate:
 * it puts a marker such as "[বাংলা ডেমো]" in front of the English, so demo
 * text can never be mistaken for a real translation. Its results are saved
 * with provider "fake" and are never reused once a real translator is on.
 */
class FakeTranslationProvider implements TranslationProvider
{
    /** The demo marker of every language of the project. */
    public static function markers(): array
    {
        $catalogue = app(\Itqan\TranslationEngine\LanguageCatalogue::class);

        return \Itqan\TranslationEngine\Models\Language::query()->get(['code', 'native_name'])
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
                'lines' => $this->eachLine($item['text'], fn (string $line) => str_starts_with($line, '## ')
                    ? '## ' . $marker . ' ' . substr($line, 3) // a story heading keeps its mark first
                    : $marker . ' ' . $line),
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
