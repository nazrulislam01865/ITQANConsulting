<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One outside API the site uses (API inventory, standard items 24, 25, 35, 46).
 * Holds the admin settings, health and circuit breaker. Keys stay in .env.
 */
class ApiIntegration extends Model
{
    public const TRANSLATION = 'openai_translation';
    public const RECAPTCHA = 'google_recaptcha';
    public const EMAIL = 'e2a_email';
    public const TRANSLATION_FALLBACK = 'translation_fallback';

    /** Display name and provider of each known API. */
    public const KNOWN = [
        self::TRANSLATION => ['Website translation (OpenAI)', 'openai'],
        self::RECAPTCHA => ['Contact form spam check (Google reCAPTCHA)', 'google'],
        self::EMAIL => ['Contact form email (e2a)', 'e2a'],
        self::TRANSLATION_FALLBACK => ['Website translation backup', 'openai_compatible'],
    ];

    protected $fillable = [
        'key',
        'name',
        'provider',
        'enabled',
        'owner_name',
        'alert_email',
        'monthly_budget_usd',
        'input_price_per_million',
        'output_price_per_million',
        'consecutive_failures',
        'circuit_open_until',
        'last_success_at',
        'last_failure_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'monthly_budget_usd' => 'decimal:2',
            'input_price_per_million' => 'decimal:4',
            'output_price_per_million' => 'decimal:4',
            'consecutive_failures' => 'integer',
            'circuit_open_until' => 'datetime',
            'last_success_at' => 'datetime',
            'last_failure_at' => 'datetime',
        ];
    }

    /** The row for an integration, made on first use if the migration's row is missing. */
    public static function for(string $key): self
    {
        return self::query()->firstOrCreate(['key' => $key], [
            'name' => self::KNOWN[$key][0] ?? $key,
            'provider' => self::KNOWN[$key][1] ?? 'unknown',
            'enabled' => true,
        ]);
    }

    public function circuitOpen(): bool
    {
        return $this->circuit_open_until !== null && $this->circuit_open_until->isFuture();
    }

    public function hasPrices(): bool
    {
        return $this->input_price_per_million !== null && $this->output_price_per_million !== null;
    }

    /** Money spent this calendar month, from the call log. */
    public function costThisMonth(): float
    {
        return (float) ApiCallLog::query()
            ->where('integration_key', $this->key)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('cost_usd');
    }

    public function budgetReached(): bool
    {
        return $this->monthly_budget_usd !== null
            && (float) $this->monthly_budget_usd > 0
            && $this->costThisMonth() >= (float) $this->monthly_budget_usd;
    }
}
