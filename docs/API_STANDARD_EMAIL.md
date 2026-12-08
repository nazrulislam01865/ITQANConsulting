# Contact form email and the ITQAN API standard

How the "new enquiry" email (integration `e2a_email`, the e2a mail API; or plain SMTP when `MAIL_MAILER=smtp`) meets each of the 50 practices of the ITQAN API Integration, Reliability & Governance Standard v2.0, and the release checklist.

**M** = mandatory, **F** = flexible. Status: **Done**, **Doc** (met by a written procedure), or **N/A** with the reason.

The enquiry is **always saved first**. The email is extra: if it fails, the visitor still sees the thank-you message, the response is marked "Email not sent" in the admin, and the email is sent again automatically.

With `MAIL_MAILER=e2a` every call goes through the shared `ApiClient` (all rows below). With `MAIL_MAILER=smtp`, Laravel's SMTP mailer is used; rows marked † then still apply (saved first, status on the response, automatic and manual resend), while call-level logging, circuit breaker and host allow-list are e2a only.

| # | Practice | M/F | Status | How |
|---|---|---|---|---|
| 1 | Automatic retry | M | Done | Inside one send: `ApiClient` retries time-outs, network errors, rate limits and 5xx. After that: † `contact:retry-emails` every 15 minutes. |
| 2 | Retry limit | M | Done | 2 quick retries per send (`config/integrations.php` › `e2a_email`); † at most 5 sends per response, only for 48 hours (`ContactNotifier::MAX_ATTEMPTS`, `RETRY_HOURS`). |
| 3 | Retry interval | M | Done | 2 and 5 seconds ±25% inside a send; † 15 minutes between sends. |
| 4 | Failure reason | M | Done | † Saved on the contact response (`email_error`, cleaned) and on the call log row. |
| 5 | Fallback API | F | Doc | Switching `MAIL_MAILER` to `smtp` (with `MAIL_HOST` etc. set) is the fallback; † the saved enquiry is always readable in the admin. |
| 6 | Notice board | M | Done | Admin › Contact messages: "Contact form email" card (Working / Last call failed / Paused / Not in use), "N emails not sent yet" count, "Email not sent" on each row, and a "Notification email" box on each response. |
| 7 | Manual retry | M | Done | † "Send email again" on each response (admins only). |
| 8 | API activity log | M | Done | `api_call_logs` (operation `send_email`): time, try, result, HTTP code, duration. No key, no email content. |
| 9 | Timeout management | M | Done | 5 s connect, 20 s per call (`E2A_TIMEOUT`). |
| 10 | Duplicate prevention | M | Done | One email per enquiry (tested); the scheduler runs `withoutOverlapping`; a sent response is never re-sent automatically. |
| 11 | Data preservation | M | Done | † The enquiry is saved before the email; a failed email stays "failed" with its reason until sent. |
| 12 | Health monitoring | M | Done | Last success / failure / failures in a row on the admin card. |
| 13 | Failure notification | M | Done | Every failure is in the Laravel log. Alert emails are **not** used for the email API itself (they would go through the same broken service); the admin notice board shows it instead. |
| 14 | Automatic recovery | F | Done | † `contact:retry-emails` (every 15 minutes) and the circuit breaker closing after 5 minutes. |
| 15 | Graceful failure | M | Done | The visitor always gets the thank-you message once the enquiry is saved. |
| 16 | API security | M | Done | Key only in `.env`, sent only over HTTPS to `api.e2a.dev` (allow-list), as a Bearer header; hidden in logs and saved errors. |
| 17 | Rate limits | M | Done | 429 is temporary; a long `Retry-After` is left to the next 15-minute run. |
| 18 | Response validation | M | Done | The answer's `status` must be accepted / sent / pending_review / scheduled / review_approved. |
| 19 | Developer testing | M | Done | `tests/Feature/ContactApiStandardTest.php`, `ContactSubmissionTest.php`. |
| 20 | API documentation | M | Done | This file, `API_INVENTORY.md`, `CONTACT_FORM_CAPTCHA_EMAIL.md`. |
| 21 | Circuit breaker | F | Done | 5 failed calls in a row pause sending for 5 minutes; failed emails wait for the next run. |
| 22 | Usage and cost monitoring | M | Done | Every send is in `api_call_logs`; e2a's own dashboard shows the plan usage. |
| 23 | Centralized API management | M | Done | `E2aTransport` sends through `app/Services/Integrations/ApiClient.php`. |
| 24 | Configuration panel | M | Doc | Key, sender, address and recipient stay in `.env` on purpose (secrets and routing). |
| 25 | Enable/disable | M | Done | `MAIL_MAILER` (`log` = nothing sent, enquiries still saved). |
| 26 | Connection testing | M | Done | "Send email again" on any response is a real end-to-end test; `php artisan contact:retry-emails` from the server. |
| 27 | Request queue | M | Done | † Failed emails are the queue: `email_status = failed`, picked up by the scheduler. |
| 28 | Dead letter queue | M | Done | † After 5 tries or 48 hours, automatic sending stops; the response stays "Not sent" until an admin presses "Send email again". |
| 29 | Priority management | F | N/A | One email per enquiry. |
| 30 | Version management | M | Doc | e2a API v1 (`E2A_API_URL`); in API_INVENTORY.md. |
| 31 | Environment separation | M | Doc | Local `.env` uses `MAIL_MAILER=log`; live has its own e2a key. |
| 32 | Mock testing | F | Done | Tests fake e2a; local uses the `log` mailer. |
| 33 | Request tracking ID | M | Done | Sent as `X-Client-Request-Id`, saved on the response (`email_correlation_id`) and each log row. |
| 34 | Data reconciliation | M | Doc | e2a acceptance is not inbox delivery: check e2a's message status with the tracking ID when an email seems lost. |
| 35 | API ownership | M | Doc | Owner in `api_integrations`; named in API_INVENTORY.md. |
| 36 | Incident management | M | Doc | Incident table in API_INVENTORY.md. |
| 37 | API caching | F | N/A | Each email is unique. |
| 38 | Key lifecycle | M | Doc | API_INVENTORY.md, Key lifecycle. |
| 39 | Budget and usage control | F | Done | Sending is capped by the contact form's rate limit and 20 retries per run. |
| 40 | Rollback plan | M | Doc | API_INVENTORY.md, Rollback. |
| 41 | Contract testing | F | Done | Tests check the address, Bearer header and accepted answer. |
| 42 | Webhook management | M | N/A | No webhooks. |
| 43 | Dependency isolation | F | Done | Email trouble never blocks saving an enquiry; circuit breaker. |
| 44 | API data privacy | M | Done | The email (with the enquiry) goes only to the one configured recipient. Logs keep no content; deleted after 90 days. |
| 45 | Business continuity | F | Doc | All enquiries are in Admin › Contact messages even when no email arrives. |
| 46 | API inventory | M | Done | `docs/API_INVENTORY.md`. |
| 47 | Root cause history | F | Doc | Incident table in API_INVENTORY.md. |
| 48 | End-to-end deadline | M | Done | 45 seconds for a send and its retries. |
| 49 | Authorization and input validation | M | Done | Form input validated; "Send email again" needs an admin login and is rate-limited. |
| 50 | Service targets | F | Doc | API_INVENTORY.md. |

## Developer release checklist

| Check | Evidence |
|---|---|
| Normal API request tested successfully | Test `test_a_failed_email_is_kept_and_sent_again_later` (last step) and the contact tests. Live: send one enquiry. |
| Invalid input, credentials and permissions tested | Tests: invalid recipient, unsafe address. |
| Timeout, network failure and invalid response tested | Test: e2a busy (503) three times. |
| Automatic retry, retry limit and execution deadline verified | Same test: 3 calls in the first send, then sent by `contact:retry-emails`. |
| Fallback mechanism tested where applicable | Enquiry saved and visible whatever happens to the email (tested). |
| Duplicate prevention and uncertain outcome reconciliation verified | "Exactly one notification" test; tracking ID for checking at e2a. |
| Failed request preservation and recovery tested | Same failure test: kept as failed, then sent. Admin resend test. |
| Notice board, logging and notifications verified | Admin page test (card, count, row flag, response box). |
| Sensitive information excluded from logs | Test checks the key is not in the saved error. |
| Authorization, input validation and secure transport verified | Admin-only resend; host allow-list test. |
| Usage limits and cost controls verified | Form rate limit; 20 per retry run. |
| API documentation and inventory updated | This file, API_INVENTORY.md, CONTACT_FORM_CAPTCHA_EMAIL.md. |
| Rollback or safe disablement verified | `MAIL_MAILER=log` (tests run this way). |
| Post-release functionality checked (after deployment) | To do on the live server: `php artisan migrate`, make sure the scheduler runs, send one enquiry and check it shows "Sent". |
