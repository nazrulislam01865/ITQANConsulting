# Translation API and the ITQAN API standard

How the OpenAI translator (step 3) meets each of the 50 practices of the ITQAN API Integration, Reliability & Governance Standard v2.0, and the release checklist.

**M** = mandatory, **F** = flexible. Status: **Done**, **Doc** (met by a written procedure), or **N/A** with the reason.

| # | Practice | M/F | Status | How |
|---|---|---|---|---|
| 1 | Automatic retry | M | Done | `ApiClient` retries only time-outs, network errors, rate limits and 5xx errors. |
| 2 | Retry limit | M | Done | 3 retries (4 calls at most), set in `config/integrations.php`. |
| 3 | Retry interval | M | Done | 5, 15, 45 seconds ±25% jitter; the provider's `Retry-After` is followed. |
| 4 | Failure reason | M | Done | HTTP code, cleaned message and category saved on the log row and the translation work. |
| 5 | Fallback API | F | N/A | Translation is not urgent; a second paid provider is not worth it. Fallback is: work waits, visitors see English, admins can translate by hand. See API_INVENTORY.md. |
| 6 | Notice board | M | Done | Admin › Translations › Translator, a short version on the Overview, and an alert on the Dashboard. |
| 7 | Manual retry | M | Done | "Try again" per item and "Try all again" (admins only); `php artisan translation:retry-failed`. |
| 8 | API activity log | M | Done | `api_call_logs`: time, operation, try number, result, HTTP code, duration, tokens, cost. No key, no sent text. |
| 9 | Timeout management | M | Done | 5 s to connect, 30 s per call (`TRANSLATION_API_TIMEOUT`). |
| 10 | Duplicate prevention | M | Done | Each piece of work is claimed once (lease); one lock per text so two workers never pay twice; saved memory is reused. Results never overwrite a published text (they become suggestions). |
| 11 | Data preservation | M | Done | Work is in the database. Paused, over-budget or rate-limited work waits; failed work is kept. |
| 12 | Health monitoring | M | Done | State (Operational, Degraded, Paused, Unavailable, Not configured), 24-hour success rate, retries, average time, last success and failure. |
| 13 | Failure notification | M | Done | Email to the alert address for a wrong key, no permission, no credit, budget used up, repeated failures, unsafe address, model not found. At most once an hour per kind. Always in the Laravel log. |
| 14 | Automatic recovery | F | Done | Waiting work is picked up every 5 minutes by the scheduler once the pause, budget or switch allows. |
| 15 | Graceful failure | M | Done | Visitors never wait for the API (it only runs in the queue). Log or email failures never break a page. |
| 16 | API security | M | Done | Key only in `.env`, sent only to `https://api.openai.com`; admin shows the last 4 characters only. |
| 17 | Rate limits | M | Done | 429 + `Retry-After` is followed; a long wait is not done inside the job, the work waits instead. "No credit" 429s are not retried. |
| 18 | Response validation | M | Done | Finished answer, valid JSON, every item back, no unknown items; then the translation checker (right script, length, lines, HTML tags, links, glossary words kept). |
| 19 | Developer testing | M | Done | `tests/Feature/Translation/OpenAiTranslatorTest.php`: success, retries, Retry-After, give-up, time-out, wrong key, no credit, bad answers, rule-breaking text, switched off, budget, circuit breaker, unsafe address, connection test, settings audit, estimate and test batch. |
| 20 | API documentation | M | Done | `docs/TRANSLATION.md`, `docs/API_INVENTORY.md`, this file. |
| 21 | Circuit breaker | F | Done | 5 failed calls in a row pause calls for 10 minutes; "Resume now" in the admin. |
| 22 | Usage and cost monitoring | M | Done | Tokens and cost per call and per month on the Translator page. |
| 23 | Centralized API management | M | Done | `app/Services/Integrations/ApiClient.php` is the one place outside calls go through; providers only build requests and read answers. |
| 24 | Configuration panel | M | Done | Owner, alert email, budget, prices, and the glossary (its own tab); validated and recorded in the settings history. Key, model and address stay in `.env` on purpose (secrets). |
| 25 | Enable/disable | M | Done | "Switch off / on" on the Translator page; only translation stops. |
| 26 | Connection testing | M | Done | "Test connection" button and `php artisan translation:test-connection` (free: reads the model's details, translates nothing). |
| 27 | Request queue | M | Done | Laravel queue `translations`; one job per piece of work. |
| 28 | Dead letter queue | M | Done | Work that used up its retries is kept as "failed" with its reason and tracking ID, and replayed only by an admin. |
| 29 | Priority management | F | Done | Translation has its own queue name, so it never delays other jobs. |
| 30 | Version management | M | Doc | Model and API version in API_INVENTORY.md; actual model saved per call; review every 3 months. |
| 31 | Environment separation | M | Doc | A separate key and `.env` per environment (API_INVENTORY.md, Key lifecycle). |
| 32 | Mock testing | F | Done | All tests fake OpenAI; the demo translator lets the whole workflow be tried for free. |
| 33 | Request tracking ID | M | Done | One ID per piece of work, sent as `X-Client-Request-Id` and saved with each try. |
| 34 | Data reconciliation | M | N/A | Translating writes nothing at OpenAI, so an unclear result is safe to repeat. Our side is checked before saving (lease and version checks). |
| 35 | API ownership | M | Done | Owner field on the Translator page; a warning shows until it is set. |
| 36 | Incident management | M | Doc | Incident table in API_INVENTORY.md; tracking IDs link it to the log. |
| 37 | API caching | F | Done | Translation memory reuses earlier translations of the same text for free. |
| 38 | Key lifecycle | M | Doc | API_INVENTORY.md, Key lifecycle (rotation every 6 months, one key per environment). |
| 39 | Budget and usage control | F | Done | Monthly budget pauses the API at 100%; `translation:estimate`; `translation:backfill --limit`. |
| 40 | Rollback plan | M | Doc | API_INVENTORY.md, Rollback. |
| 41 | Contract testing | F | Done | Tests check the exact request (model, JSON mode, headers) and answer form we rely on. |
| 42 | Webhook management | M | N/A | No webhooks are used. |
| 43 | Dependency isolation | F | Done | Own queue; one call at a time per piece of work; circuit breaker; deadline. |
| 44 | API data privacy | M | Done | Only public English website text is sent. Logs keep no text and are deleted after 90 days (`api:prune-logs`, daily). |
| 45 | Business continuity | F | Doc | When OpenAI is down: English shows, work waits, admins can translate by hand (API_INVENTORY.md). |
| 46 | API inventory | M | Done | `docs/API_INVENTORY.md`. |
| 47 | Root cause history | F | Doc | Incident table in API_INVENTORY.md. |
| 48 | End-to-end deadline | M | Done | 150 seconds for a call and all its retries; the job and lease are longer, so they never cut it short. |
| 49 | Authorization and input validation | M | Done | Admin pages need an admin login; settings are validated; HTTPS only to the allowed host. |
| 50 | Service targets | F | Doc | API_INVENTORY.md. |

## Developer release checklist (step 3)

| Check | Evidence |
|---|---|
| Normal API request tested successfully | Test `test_a_good_answer_is_published_logged_and_costed`. On a real key: "Test connection", then `translation:backfill --limit=10`. |
| Invalid input, credentials and permissions tested | Tests for a wrong key (401), no credit, unsafe address, invalid settings. |
| Timeout, network failure and invalid response tested | Tests for time-outs, 5xx, unfinished, non-JSON and incomplete answers. |
| Automatic retry, retry limit and execution deadline verified | Tests: 2 retries then success, give up after 3, Retry-After. |
| Fallback mechanism tested where applicable | N/A (no second provider). The waiting behaviour is tested (switched off, budget). |
| Duplicate prevention and uncertain outcome reconciliation verified | Existing step 2 tests (lease, lock, memory); no writes at OpenAI. |
| Failed request preservation and recovery tested | Failed work is kept and retried from the admin (tests). |
| Notice board, logging and notifications verified | Tests check the notice board, the dashboard alert, log rows and alert emails (once an hour). |
| Sensitive information excluded from logs | Test checks the key is hidden in the log, the work and the email. |
| Authorization, input validation and secure transport verified | Admin-only pages; settings validation test; HTTPS and host test. |
| Usage limits and cost controls verified | Budget test; cost per call test; estimate command test. |
| API documentation and inventory updated | This file, API_INVENTORY.md, TRANSLATION.md. |
| Rollback or safe disablement verified | Switch-off test; rollback steps in API_INVENTORY.md. |
| Post-release functionality checked (after deployment) | To do on the live server after deploy: Test connection, a 10-item batch, check the Translator page. |
