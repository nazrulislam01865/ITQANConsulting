<?php

namespace App\Services\Integrations;

use App\Mail\ApiFailureAlert;
use App\Models\ApiIntegration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tells people about serious API problems (standard item 13).
 * Always written to the Laravel log; emailed to the API's alert address at
 * most once an hour per kind of problem. A failing email never breaks the site.
 */
class ApiAlerts
{
    public function notify(ApiIntegration $integration, ApiCallException $error): void
    {
        Log::error('[API] ' . $integration->name . ' · ' . ApiCallException::label($error->category) . ': ' . $error->getMessage());

        $email = trim((string) $integration->alert_email);

        // When the email API itself is failing, an alert email would go through
        // the same failing API (and could loop), so it is only logged.
        if ($integration->key === ApiIntegration::EMAIL && config('mail.default') === 'e2a') {
            return;
        }

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $minutes = (int) (ApiClient::settings($integration->key)['alert_every_minutes'] ?? 60);

        try {
            if (! Cache::add('api-alert:' . $integration->key . ':' . $error->category, now()->timestamp, now()->addMinutes(max(1, $minutes)))) {
                return;
            }

            Mail::to($email)->send(new ApiFailureAlert($integration->name, $error->category, $error->getMessage(), $error->correlationId));
        } catch (Throwable $e) {
            Log::error('[API] The alert email for ' . $integration->name . ' could not be sent: ' . $e::class);
        }
    }
}
