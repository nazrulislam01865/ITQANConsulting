<?php

namespace App\Services\Translation\Providers;

use App\Contracts\TranslationProvider;
use App\Models\ApiIntegration;
use App\Services\Integrations\ApiCallException;
use App\Services\Integrations\ApiClient;
use App\Services\Translation\TranslationProviderException;
use Illuminate\Http\Client\Response;

/**
 * The real translator: OpenAI's Chat Completions API (model from
 * TRANSLATION_API_MODEL, e.g. gpt-6-luna).
 *
 * Only the English website text, its kind (heading, button...) and the
 * glossary are sent: never visitor data, emails or keys. The call goes
 * through ApiClient, which adds the time limits, retries, logging, budget,
 * circuit breaker and alerts required by the API standard. The answer is
 * checked here (complete, valid JSON, every item back) and then again by
 * TranslationValidator before anything is saved.
 */
class OpenAiTranslationProvider implements TranslationProvider
{
    private const LANGUAGES = [
        'bn' => 'Bangla (Bengali script, as used in Bangladesh)',
        'zh-CN' => 'Simplified Chinese (Mainland China)',
    ];

    /**
     * @param string $slot "primary" (config translation.api, OpenAI) or "fallback"
     *   (config translation.fallback: any AI with an OpenAI-style Chat Completions
     *   API, used only when the primary one is down). Same request, same checks.
     */
    public function __construct(private readonly ApiClient $client, private readonly string $slot = 'primary')
    {
    }

    /** The backup translator: same code, its own settings, key and API health record. */
    public static function fallback(): self
    {
        return new self(app(ApiClient::class), 'fallback');
    }

    public function name(): string
    {
        return $this->slot === 'fallback'
            ? (trim((string) config('translation.fallback.name')) ?: 'fallback')
            : 'openai';
    }

    /** Setting of this slot: key, url or model. */
    private function setting(string $name): string
    {
        return (string) config(($this->slot === 'fallback' ? 'translation.fallback.' : 'translation.api.') . $name);
    }

    private function integrationKey(): string
    {
        return $this->slot === 'fallback' ? ApiIntegration::TRANSLATION_FALLBACK : ApiIntegration::TRANSLATION;
    }

    private function envPrefix(): string
    {
        return $this->slot === 'fallback' ? 'TRANSLATION_FALLBACK_API_' : 'TRANSLATION_API_';
    }

    public function translate(array $items, string $sourceLocale, string $targetLocale, array $context = []): array
    {
        $model = $this->setting('model');

        if ($model === '') {
            throw new TranslationProviderException($this->envPrefix() . 'MODEL is not set in .env.', category: ApiCallException::NOT_CONFIGURED, deferred: true, retryAfterSeconds: 3600);
        }

        $ids = array_map(fn (array $item) => (string) $item['id'], $items);

        try {
            $result = $this->client->send($this->integrationKey(), [
                'operation' => 'translate',
                'method' => 'POST',
                'url' => $this->setting('url'),
                'token' => $this->setting('key'),
                'reference' => $context['reference'] ?? null,
                'correlation_id' => $context['correlation_id'] ?? null,
                'payload' => [
                    'model' => $model,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $this->instructions($targetLocale, (array) ($context['glossary'] ?? []))],
                        ['role' => 'user', 'content' => json_encode([
                            'target_language' => self::LANGUAGES[$targetLocale] ?? $targetLocale,
                            'items' => array_map(fn (array $item) => [
                                'id' => (string) $item['id'],
                                'where' => $item['context'],
                                'format' => $item['format'],
                                'text' => $item['text'],
                            ], $items),
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
                    ],
                ],
                'validate' => fn (Response $response) => $this->read($response, $ids),
                'usage' => fn (Response $response) => [
                    'model' => $response->json('model'),
                    'input_tokens' => $response->json('usage.prompt_tokens'),
                    'output_tokens' => $response->json('usage.completion_tokens'),
                ],
            ]);
        } catch (ApiCallException $e) {
            throw TranslationProviderException::fromApi($e);
        }

        return [
            'items' => $result['data'],
            'usage' => array_filter([
                'input_tokens' => $result['usage']['input_tokens'] ?? null,
                'output_tokens' => $result['usage']['output_tokens'] ?? null,
                'attempts' => $result['attempts'],
                'correlation_id' => $result['correlation_id'],
            ], fn ($v) => $v !== null),
            'provider' => $this->name(),
            'model' => $result['usage']['model'] ?? $model,
        ];
    }

    /**
     * Checks the key and the model without translating anything and without
     * cost (standard item 26): asks OpenAI for the model's details.
     *
     * @return array{ok:bool,message:string,correlation_id:?string}
     */
    public function testConnection(): array
    {
        $model = $this->setting('model');

        if ($model === '') {
            return ['ok' => false, 'message' => $this->envPrefix() . 'MODEL is not set in .env.', 'correlation_id' => null];
        }

        $base = preg_replace('~/chat/completions/?$~', '', $this->setting('url'));

        try {
            $result = $this->client->send($this->integrationKey(), [
                'operation' => 'test_connection',
                'method' => 'GET',
                'url' => rtrim((string) $base, '/') . '/models/' . rawurlencode($model),
                'token' => $this->setting('key'),
                'guard' => false,
                'retry' => false,
                'validate' => function (Response $response) use ($model) {
                    if ($response->json('id') === null) {
                        throw new ApiCallException('The answer did not describe the model.', ApiCallException::INVALID_RESPONSE);
                    }

                    return $response->json('id');
                },
                'usage' => fn () => ['model' => $model],
            ]);
        } catch (ApiCallException $e) {
            return ['ok' => false, 'message' => ApiCallException::label($e->category) . '. ' . $e->getMessage(), 'correlation_id' => $e->correlationId];
        }

        return ['ok' => true, 'message' => 'Connected. The key works and the model "' . $result['data'] . '" is available. Nothing was translated and nothing was charged.', 'correlation_id' => $result['correlation_id']];
    }

    /**
     * Reads and checks the answer: finished (not cut off or refused), valid
     * JSON, and exactly the requested items, each with text.
     *
     * @param list<string> $ids
     * @return array<string,string>
     */
    private function read(Response $response, array $ids): array
    {
        $choice = $response->json('choices.0');

        if (! is_array($choice)) {
            throw new ApiCallException('The answer had no translation in it.', ApiCallException::INVALID_RESPONSE);
        }

        if (! empty($choice['message']['refusal'])) {
            throw new ApiCallException('The translator refused: ' . ApiClient::clean((string) $choice['message']['refusal']), ApiCallException::INVALID_RESPONSE);
        }

        $finish = $choice['finish_reason'] ?? null;

        if ($finish !== null && $finish !== 'stop') {
            throw new ApiCallException('The answer was not finished (' . $finish . '), so it was not used.', ApiCallException::INVALID_RESPONSE);
        }

        $decoded = json_decode((string) ($choice['message']['content'] ?? ''), true);
        $list = is_array($decoded) ? ($decoded['translations'] ?? null) : null;

        if (! is_array($list)) {
            throw new ApiCallException('The answer was not in the agreed JSON form.', ApiCallException::INVALID_RESPONSE);
        }

        $out = [];

        foreach ($list as $entry) {
            $id = is_array($entry) ? (string) ($entry['id'] ?? '') : '';
            $text = is_array($entry) ? ($entry['text'] ?? null) : null;

            if (! in_array($id, $ids, true) || ! is_string($text) || trim($text) === '' || isset($out[$id])) {
                throw new ApiCallException('The answer had a missing, empty, repeated or unknown item.', ApiCallException::INVALID_RESPONSE);
            }

            $out[$id] = $text;
        }

        if (count($out) !== count($ids)) {
            throw new ApiCallException('The answer did not include every item (' . count($out) . ' of ' . count($ids) . ').', ApiCallException::INVALID_RESPONSE);
        }

        return $out;
    }

    /** @param list<string> $glossary */
    private function instructions(string $targetLocale, array $glossary): string
    {
        $language = self::LANGUAGES[$targetLocale] ?? $targetLocale;
        $keep = $glossary !== [] ? implode(', ', $glossary) : 'none';
        $numbers = \App\Support\LocalDigits::uses($targetLocale)
            ? 'write numbers with the language\'s own digits (' . implode('', \App\Support\LocalDigits::DIGITS[$targetLocale]) . '), except inside names, codes, web and email addresses'
            : 'write numbers with the digits 0-9';

        return <<<TXT
        You translate the website of ITQAN Consulting, a business consulting and technology company in Bangladesh, from English into {$language}.

        Rules:
        1. Write natural, clear, professional {$language} for business readers. Keep the meaning and tone; do not translate word for word, and do not add or leave out information.
        2. Never translate or transliterate these glossary words; copy them exactly as written, in Latin letters: {$keep}. Also keep company, product and people's names, email addresses, web addresses and symbols such as %, +, ® and © as they are. Numbers: {$numbers}.
        3. HTML: keep every tag (for example <br>, <em>, <strong>) exactly as written and in the same order. Translate only the words between tags.
        4. "where" tells you where the text is shown. Button labels, menu items and tags must stay short.
        5. Format "lines": the same number of lines, each line translated on its own line; a line starting with "## " is a heading and keeps "## " at the start. Format "pairs": every line is "heading | text"; keep " | " between them and the same number of lines. Format "text" and "html": one piece of text.
        6. Do not add notes, quotes or explanations.

        Answer only with a JSON object of this form, with one entry for each item you were given:
        {"translations": [{"id": "the item id", "text": "the translation"}]}
        TXT;
    }
}
