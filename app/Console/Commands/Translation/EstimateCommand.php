<?php

namespace App\Console\Commands\Translation;

use App\Models\ApiIntegration;
use App\Models\Language;
use App\Models\Translation;
use App\Models\TranslationSource;
use App\Services\Translation\TranslationMemoryService;
use Illuminate\Console\Command;

/**
 * Rough size and cost of translating everything that is missing, before
 * anything is sent (API standard items 22 and 39). Changes nothing.
 */
class EstimateCommand extends Command
{
    protected $signature = 'translation:estimate {--locale= : Only this language, for example bn or zh-CN}';

    protected $description = 'Estimate tokens and cost of the missing translations (changes nothing, sends nothing)';

    /** Words sent with every call besides the text: the rules and the glossary. */
    private const TOKENS_PER_CALL = 450;

    /** Rough tokens of output per token of English input. Bangla script uses many more tokens. */
    private const OUTPUT_RATIO = ['bn' => 2.5, 'zh-CN' => 1.3];

    public function handle(TranslationMemoryService $memory): int
    {
        $languages = Language::query()->targets()->where('auto_translate', true)
            ->when($this->option('locale'), fn ($q, $code) => $q->where('code', $code))
            ->ordered()->get();

        if ($languages->isEmpty()) {
            $this->error('No language to estimate. Check --locale or the "make new translations" switch in Admin > Translations.');

            return self::FAILURE;
        }

        $integration = ApiIntegration::for(ApiIntegration::TRANSLATION);
        $sources = TranslationSource::query()->where('active', true)->get();
        $rows = [];
        $total = ['calls' => 0, 'in' => 0, 'out' => 0];

        foreach ($languages as $language) {
            $calls = 0;
            $chars = 0;

            foreach ($sources as $source) {
                $current = Translation::query()->where('source_id', $source->id)->where('locale', $language->code)
                    ->where('source_hash', $source->source_hash)->where('origin', '!=', 'fake')->exists();

                if ($current || $memory->find($memory->key($source, $language->code))) {
                    continue;
                }

                $calls++;
                $chars += mb_strlen($source->source_text);
            }

            $in = $calls * self::TOKENS_PER_CALL + (int) ceil($chars / 4);
            $out = (int) ceil($chars / 4 * (self::OUTPUT_RATIO[$language->code] ?? 1.5)) + $calls * 20;
            $rows[] = [$language->name . ' (' . $language->code . ')', number_format($calls), number_format($in), number_format($out), $this->cost($integration, $in, $out)];
            $total = ['calls' => $total['calls'] + $calls, 'in' => $total['in'] + $in, 'out' => $total['out'] + $out];
        }

        $rows[] = ['Total', number_format($total['calls']), number_format($total['in']), number_format($total['out']), $this->cost($integration, $total['in'], $total['out'])];

        $this->table(['Language', 'Calls', 'Tokens sent (about)', 'Tokens back (about)', 'Cost (about)'], $rows);
        $this->line('Model: ' . (config('translation.api.model') ?: 'not set') . '. Already translated text and saved memory are not counted: they cost nothing.');
        $this->line('This is a rough guess. Models that "think" before answering can use more output tokens. Run a small batch first (translation:backfill --limit=10) and compare with Admin > Translations > Translator.');

        if (! $integration->hasPrices()) {
            $this->warn('Cost is not shown because the model prices are not set. Add them in Admin > Translations > Translator > Settings.');
        } elseif ($integration->monthly_budget_usd !== null) {
            $this->line('Monthly budget: $' . number_format((float) $integration->monthly_budget_usd, 2) . ' (spent so far this month: $' . number_format($integration->costThisMonth(), 4) . ').');
        }

        $this->line('Nothing was sent and nothing was changed.');

        return self::SUCCESS;
    }

    private function cost(ApiIntegration $integration, int $in, int $out): string
    {
        if (! $integration->hasPrices()) {
            return '–';
        }

        $cost = ($in * (float) $integration->input_price_per_million + $out * (float) $integration->output_price_per_million) / 1_000_000;

        return '$' . number_format($cost, $cost < 1 ? 4 : 2);
    }
}
