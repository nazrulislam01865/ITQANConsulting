# API inventory

Register of the outside APIs this website uses (ITQAN API Integration Standard v2.0, items 30, 35, 38, 40, 46, 47, 50). Update it whenever an API is added, changed, paused or removed.

| API | Status | Used for | Owner | Settings |
|---|---|---|---|---|
| OpenAI Chat Completions (`openai_translation`) | Active from step 3 (off until `TRANSLATION_DRIVER=openai`) | Bangla and Chinese translations of the website text | Set in Admin › Translations › Translator › Settings | `.env` `TRANSLATION_*`, `config/translation.php`, `config/integrations.php`, admin page |
| Email sending (`MAIL_MAILER`: SMTP or the e2a API) | Active | Contact form emails and API alert emails | Website owner | `.env` `MAIL_*`, `config/mail.php` (see CONTACT_FORM_CAPTCHA_EMAIL.md) |
| Google reCAPTCHA | Active when `CONTACT_CAPTCHA_ENABLED=true` | Spam check on the contact form | Website owner | `.env` `RECAPTCHA_*`, `config/itqan_contact.php` |
| Google Fonts | Active | Website fonts (no key) | Website owner | `resources/views/frontend/layouts/site.blade.php` |

The rest of this page covers the translation API. The other APIs are older; they are to be brought under the same standard when they are next changed.

## OpenAI translation API

| | |
|---|---|
| Provider and address | OpenAI, `https://api.openai.com/v1/chat/completions` (only `api.openai.com` over HTTPS is allowed) |
| Model | `TRANSLATION_API_MODEL` (planned: `gpt-6-luna`). The model name OpenAI actually used is saved with every call in the activity log. |
| API version | Chat Completions v1, JSON answers (`response_format: json_object`). Check OpenAI's deprecation page every 3 months and before changing the model. |
| Code | `app/Services/Translation/Providers/OpenAiTranslationProvider.php`, through the shared `app/Services/Integrations/ApiClient.php` |
| What is sent | Only the public English website text, where it appears (heading, button…) and the glossary. Never visitor data, contact messages, emails or keys. |
| Cost control | Tokens and cost per call in Admin › Translations › Translator; monthly budget there pauses the API when reached; `php artisan translation:estimate` before big runs. |
| Fallback | No second translator (not needed: translation is not urgent). When OpenAI is down, work waits and runs later; visitors see English for anything not yet translated; admins can write a translation by hand. |
| Service targets | 95% of calls work on the first or a retried try; a translation is ready within 1 hour of an English change when the service is up; a critical problem is seen (email or notice board) within 1 hour. |

### Key lifecycle

- One key per environment (your PC, staging, live), each made in the OpenAI dashboard under a project limited to this use, with a monthly limit set there too.
- The key lives only in that server's `.env`. Admin shows only its last 4 characters.
- Rotate the key every 6 months, and at once if it may have leaked or a person with access leaves: make a new key, put it in `.env`, run `php artisan config:clear` (live: `php artisan config:cache`), press **Test connection**, then delete the old key in OpenAI.
- Record each rotation in the change log below.

### Rollback and safe switching off

1. Quickest: Admin › Translations › Translator › **Switch off**. Nothing is sent; work waits; the website keeps showing the published translations.
2. Back to the demo: `.env` `TRANSLATION_DRIVER=fake`, then `php artisan config:clear`.
3. Everything off: `.env` `TRANSLATION_ENABLED=false`.
4. A bad translation: open the field, **Restore this version** or write your own. Each published version is kept.
5. Code rollback: deploy the previous commit. The step 3 tables can stay; they do nothing without the code. To remove them too: `php artisan migrate:rollback --step=1` (only the newest migration).

### Change log

| Date | Change | By |
|---|---|---|
| 2026-12-09 | OpenAI translator added (step 3), off until switched to `openai` | Developer |
| 2026-12-10 | Instructions changed: glossary words must not be translated (glossary now edited in the admin and checked); Bangla answers use Bangla digits | Developer |

### Incidents and causes

Record every significant or repeated failure: what happened, the tracking ID from the notice board or activity log, the cause, the fix, and what stops it happening again.

| Date | What happened | Tracking ID | Cause | Fix | Prevention |
|---|---|---|---|---|---|
| | | | | | |
