<?php

namespace App\Services\Translation\Providers;

use App\Contracts\TranslationProvider;

/**
 * Free stand-in translator for trying the workflow. It does not translate:
 * it puts a marker such as "[বাংলা ডেমো]" in front of the English, so demo
 * text can never be mistaken for a real translation. Its results are saved
 * with provider "fake" and are never reused once a real translator is on.
 */
class FakeTranslationProvider implements TranslationProvider
{
    public const MARKERS = [
        'bn' => '[বাংলা ডেমো]',
        'zh-CN' => '[中文演示]',
    ];

    public function name(): string
    {
        return 'fake';
    }

    public function translate(array $items, string $sourceLocale, string $targetLocale, array $context = []): array
    {
        $marker = self::MARKERS[$targetLocale] ?? '[' . $targetLocale . ' demo]';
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
