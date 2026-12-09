<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\Translation\RetryFailedCommand;
use App\Http\Controllers\Controller;
use App\Models\ApiSettingChange;
use App\Models\Language;
use App\Services\Integrations\TranslatorStatus;
use App\Services\Translation\Providers\OpenAiTranslationProvider;
use App\Services\Translation\TranslationManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Admin > Translations > Translator: the translator API's state, health,
 * usage, settings, notice board and activity log (API standard items 6, 7,
 * 8, 12, 22, 24, 25, 26). The API key is never shown, only its last 4 characters.
 */
class TranslatorApiController extends Controller
{
    /** Settings an admin may change here; every change is recorded. */
    private const FIELDS = [
        'owner_name' => 'Owner',
        'alert_email' => 'Alert email',
        'monthly_budget_usd' => 'Monthly budget (USD)',
        'input_price_per_million' => 'Input price per million tokens (USD)',
        'output_price_per_million' => 'Output price per million tokens (USD)',
    ];

    public function __construct(private readonly TranslatorStatus $status)
    {
    }

    public function show(): View
    {
        abort_unless(TranslationManager::ready() && TranslatorStatus::ready(), 500, 'Please run the database migrations first (php artisan migrate).');

        $integration = $this->status->integration();
        $health = $this->status->health($integration);
        $key = (string) config('translation.api.key');

        return view('admin.translations.translator', [
            'integration' => $integration,
            'health' => $health,
            'state' => $this->status->state($integration, $health),
            'notices' => $this->status->notices($integration),
            'failed' => $this->status->failedQuery()->paginate(15)->withQueryString(),
            'waiting' => $this->status->waitingCount(),
            'calls' => $this->status->recentCalls($integration),
            'changes' => ApiSettingChange::query()->where('integration_key', $integration->key)->with('user')->latest('id')->limit(15)->get(),
            'languages' => Language::query()->ordered()->get(),
            'env' => [
                'enabled' => (bool) config('translation.enabled'),
                'driver' => (string) config('translation.driver'),
                'model' => (string) config('translation.api.model'),
                'key_hint' => $key !== '' ? '…' . substr($key, -4) : null,
                'queue' => config('translation.queue.connection') ?: config('queue.default'),
            ],
            'fields' => self::FIELDS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'owner_name' => ['nullable', 'string', 'max:120'],
            'alert_email' => ['nullable', 'email', 'max:190'],
            'monthly_budget_usd' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'input_price_per_million' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'output_price_per_million' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $integration = $this->status->integration();
        $changed = 0;

        foreach (self::FIELDS as $field => $label) {
            $old = $integration->getRawOriginal($field);
            $new = isset($data[$field]) && $data[$field] !== '' ? trim((string) $data[$field]) : null;

            if ($this->same($old, $new)) {
                continue;
            }

            $integration->{$field} = $new;
            $this->audit($request, $field, $old, $new);
            $changed++;
        }

        $integration->save();

        return $this->back()->with('status', $changed ? 'Settings saved (' . $changed . ' ' . ($changed === 1 ? 'change' : 'changes') . ', recorded in the history).' : 'Nothing changed.');
    }

    /** Switch the translator off or on. Off keeps all work waiting; on also clears a pause after failures. */
    public function toggle(Request $request): RedirectResponse
    {
        $integration = $this->status->integration();
        $on = $request->boolean('enabled');

        $integration->forceFill(['enabled' => $on] + ($on ? ['circuit_open_until' => null, 'consecutive_failures' => 0] : []))->save();
        $this->audit($request, 'enabled', $on ? 'off' : 'on', $on ? 'on' : 'off');

        return $this->back()->with('status', $on
            ? 'Translator switched on. Waiting work starts within 5 minutes.'
            : 'Translator switched off. Nothing is sent; work waits until you switch it on.');
    }

    /** Ends a pause after repeated failures, once the cause is fixed. */
    public function resume(Request $request): RedirectResponse
    {
        $integration = $this->status->integration();
        $integration->forceFill(['circuit_open_until' => null, 'consecutive_failures' => 0])->save();
        $this->audit($request, 'circuit', 'paused', 'resumed');

        return $this->back()->with('status', 'Resumed. Waiting work starts within 5 minutes.');
    }

    public function test(OpenAiTranslationProvider $provider): RedirectResponse
    {
        if (config('translation.driver') !== 'openai') {
            return $this->back()->with('status', 'The demo translator is in use (TRANSLATION_DRIVER=fake). It needs no connection. Set TRANSLATION_DRIVER=openai to test OpenAI.');
        }

        $result = $provider->testConnection();
        $message = $result['message'] . ($result['correlation_id'] ? ' Tracking ID: ' . $result['correlation_id'] : '');

        return $result['ok']
            ? $this->back()->with('status', $message)
            : $this->back()->withErrors(['translator' => $message]);
    }

    public function retryFailed(TranslationManager $manager): RedirectResponse
    {
        if (! $manager->enabled()) {
            return $this->back()->withErrors(['translator' => 'Making translations is switched off (TRANSLATION_ENABLED=false).']);
        }

        $failed = $this->status->failedQuery()->get();

        foreach ($failed as $request) {
            RetryFailedCommand::reset($request);
        }

        $manager->dispatch($failed->all());

        return $this->back()->with('status', $failed->count() . ' failed ' . ($failed->count() === 1 ? 'translation' : 'translations') . ' queued again.');
    }

    private function audit(Request $request, string $field, mixed $old, mixed $new): void
    {
        ApiSettingChange::query()->create([
            'integration_key' => $this->status->integration()->key,
            'user_id' => $request->user()?->id,
            'field' => $field,
            'old_value' => $old === null ? null : mb_substr((string) $old, 0, 255),
            'new_value' => $new === null ? null : mb_substr((string) $new, 0, 255),
        ]);
    }

    private function same(mixed $old, mixed $new): bool
    {
        if ($old === null || $new === null) {
            return $old === $new;
        }

        return is_numeric($old) && is_numeric($new) ? (float) $old === (float) $new : (string) $old === (string) $new;
    }

    private function back(): RedirectResponse
    {
        // The same page it was sent from, so a ?group=… (Back to …) is kept.
        $previous = (string) strtok(url()->previous(), '#');
        $page = route('admin.translations.translator');

        return redirect()->to((str_starts_with($previous, $page) ? $previous : $page) . '#admin-alert');
    }
}
