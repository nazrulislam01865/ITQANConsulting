# Google reCAPTCHA and the ITQAN API standard

How the contact form's spam check (Google reCAPTCHA v2, integration `google_recaptcha`) meets each of the 50 practices of the ITQAN API Integration, Reliability & Governance Standard v2.0, and the release checklist.

**M** = mandatory, **F** = flexible. Status: **Done**, **Doc** (met by a written procedure), or **N/A** with the reason.

A visitor waits for this call, so it is kept short: 3 s to connect, 5 s per call, **one** quick retry after 1 second, and the whole check ends within 10 seconds. It **fails closed**: if the check cannot be done, the form is not accepted and the visitor is asked to try again (a spam check that lets everything through when Google is down would not protect anything).

| # | Practice | M/F | Status | How |
|---|---|---|---|---|
| 1 | Automatic retry | M | Done | `ApiClient` retries time-outs, network errors, rate limits and 5xx errors. |
| 2 | Retry limit | M | Done | 1 retry (2 calls at most), `config/integrations.php` › `google_recaptcha`. |
| 3 | Retry interval | M | Done | 1 second ±25%. A `Retry-After` longer than 2 seconds is not waited for (the visitor is waiting). |
| 4 | Failure reason | M | Done | HTTP code, category and cleaned message on the call log row and on the integration's last error. |
| 5 | Fallback API | F | Done | `www.recaptcha.net` is allowed as a second address (`RECAPTCHA_VERIFY_URL`) if `www.google.com` is blocked. No second CAPTCHA provider: the form and its keys are tied to reCAPTCHA. |
| 6 | Notice board | M | Done | Admin › Contact messages: "Contact form spam check" card with Working / Last call failed / Paused / Not in use, last success and last problem. |
| 7 | Manual retry | M | N/A | The visitor's one-time token cannot be checked twice; the visitor simply sends the form again. "Test the spam check" lets an admin check the service. |
| 8 | API activity log | M | Done | `api_call_logs` (operation `verify` or `connection_test`): time, try, result, HTTP code, duration. No secret, no token, no visitor data. |
| 9 | Timeout management | M | Done | 3 s connect, 5 s per call (`RECAPTCHA_TIMEOUT`). |
| 10 | Duplicate prevention | M | N/A | Checking a token changes nothing; Google accepts each token once by design. |
| 11 | Data preservation | M | Done | The form refills the visitor's answers on any failure (`withInput`), so nothing typed is lost. |
| 12 | Health monitoring | M | Done | Last success, last failure, failures in a row on the admin card. |
| 13 | Failure notification | M | Done | Wrong secret key, unsafe address, missing key and repeated failures (circuit breaker) are logged and emailed to the integration's alert address, at most once an hour per kind. |
| 14 | Automatic recovery | F | Done | The circuit breaker closes by itself after 2 minutes. |
| 15 | Graceful failure | M | Done | The visitor sees "please try again" in their language; the page never breaks. |
| 16 | API security | M | Done | Secret only in `.env`, sent only over HTTPS to `www.google.com` / `www.recaptcha.net`, in the form body (never in a URL), and hidden in all logs. |
| 17 | Rate limits | M | Done | 429 is treated as temporary; the form itself is limited by `throttle:contact-form`. |
| 18 | Response validation | M | Done | The answer must be JSON with a `success` field; `invalid-input-secret` is treated as our setup error (alerted), not the visitor's; optional hostname check (`RECAPTCHA_EXPECTED_HOSTNAME`). |
| 19 | Developer testing | M | Done | `tests/Feature/ContactApiStandardTest.php` and `ContactSubmissionTest.php`. |
| 20 | API documentation | M | Done | This file, `API_INVENTORY.md`, `CONTACT_FORM_CAPTCHA_EMAIL.md`. |
| 21 | Circuit breaker | F | Done | 5 failed calls in a row pause calls for 2 minutes (the form is refused meanwhile). |
| 22 | Usage and cost monitoring | M | Done | Every call is in `api_call_logs`. reCAPTCHA is free up to Google's monthly limit (see Google's reCAPTCHA admin console). |
| 23 | Centralized API management | M | Done | Through `app/Services/Integrations/ApiClient.php`; `RecaptchaVerifier` only builds the request and reads the answer. |
| 24 | Configuration panel | M | Doc | Keys, address and time-out stay in `.env` on purpose (secrets). Owner and alert email are in the `api_integrations` row (see API_INVENTORY.md for how to set them). |
| 25 | Enable/disable | M | Done | `CONTACT_CAPTCHA_ENABLED` in `.env`. Switching it off removes spam protection, so it is not a button. |
| 26 | Connection testing | M | Done | "Test the spam check" button: sends a dummy token; Google refusing the token but accepting the secret proves the setup works. |
| 27 | Request queue | M | N/A | The answer is needed before the form can be saved; it cannot wait in a queue. |
| 28 | Dead letter queue | M | N/A | Nothing is left to replay (see 7). |
| 29 | Priority management | F | N/A | One small call per form. |
| 30 | Version management | M | Doc | reCAPTCHA v2 Checkbox, `siteverify` endpoint; in API_INVENTORY.md; reviewed every 6 months. |
| 31 | Environment separation | M | Doc | Separate keys per domain (localhost / staging / live) in each `.env`. |
| 32 | Mock testing | F | Done | Tests fake Google; scratch servers run with the check switched off. |
| 33 | Request tracking ID | M | Done | One ID per check, sent as `X-Client-Request-Id` and saved with each try. |
| 34 | Data reconciliation | M | N/A | Nothing is written at Google. |
| 35 | API ownership | M | Doc | Owner field in `api_integrations`; named in API_INVENTORY.md. |
| 36 | Incident management | M | Doc | Incident table in API_INVENTORY.md. |
| 37 | API caching | F | N/A | Each token is single-use. |
| 38 | Key lifecycle | M | Doc | API_INVENTORY.md, Key lifecycle. |
| 39 | Budget and usage control | F | N/A | Free tier; the form's own rate limit caps calls. |
| 40 | Rollback plan | M | Doc | API_INVENTORY.md, Rollback. |
| 41 | Contract testing | F | Done | Tests check the exact request (form body with `secret`, `response`, no Bearer header) and the answer fields used. |
| 42 | Webhook management | M | N/A | No webhooks. |
| 43 | Dependency isolation | F | Done | Short deadline and circuit breaker; a Google problem only affects the contact form. |
| 44 | API data privacy | M | Done | Only the token and the visitor's IP (needed by Google) are sent. Logs keep neither; deleted after 90 days. |
| 45 | Business continuity | F | Doc | When Google is down, visitors can still email or WhatsApp from the contact section. |
| 46 | API inventory | M | Done | `docs/API_INVENTORY.md`. |
| 47 | Root cause history | F | Doc | Incident table in API_INVENTORY.md. |
| 48 | End-to-end deadline | M | Done | 10 seconds for the check and its retry. |
| 49 | Authorization and input validation | M | Done | Token length is validated; the test button needs an admin login and is rate-limited. |
| 50 | Service targets | F | Doc | API_INVENTORY.md. |

## Developer release checklist

| Check | Evidence |
|---|---|
| Normal API request tested successfully | Test `test_the_spam_check_goes_through_the_api_client_and_is_logged`. Live: "Test the spam check", then send the form once. |
| Invalid input, credentials and permissions tested | Tests: missing keys, missing token, rejected token, wrong secret key. |
| Timeout, network failure and invalid response tested | Test: Google down (503) → one retry → form refused. |
| Automatic retry, retry limit and execution deadline verified | Same test: exactly 2 calls, logged as retrying then failed. |
| Fallback mechanism tested where applicable | Second allowed address; form keeps the visitor's answers. |
| Duplicate prevention and uncertain outcome reconciliation verified | N/A (read-only check). |
| Failed request preservation and recovery tested | Form refills the answers; circuit breaker recovers by itself. |
| Notice board, logging and notifications verified | Admin card test; log rows test; alerts through the shared `ApiAlerts`. |
| Sensitive information excluded from logs | Test checks the secret is not in the log. |
| Authorization, input validation and secure transport verified | Admin-only test button; host allow-list (HTTPS only). |
| Usage limits and cost controls verified | Form rate limit (`throttle:contact-form`). |
| API documentation and inventory updated | This file, API_INVENTORY.md, CONTACT_FORM_CAPTCHA_EMAIL.md. |
| Rollback or safe disablement verified | `CONTACT_CAPTCHA_ENABLED=false` (tested by the existing contact tests). |
| Post-release functionality checked (after deployment) | To do on the live server: run `php artisan migrate`, press "Test the spam check", send one real enquiry. |
