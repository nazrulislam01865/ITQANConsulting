# Website translation (Bangla and Chinese)

English is the original. Bangla (`bn`) and Simplified Chinese (`zh-CN`) copies are made in the background, saved for good in the database and approved in **Admin > Translations**. The translated home page is at `/bn` and `/zh-cn`. Visitors only see a language after it is switched on in Admin > Translations; until then a signed-in admin can preview it.

## What is built

| Step | What it does |
|---|---|
| 1. Foundation | 7 tables (`languages`, `translation_sources`, `translations`, `translation_memory`, `translation_suggestions`, `translation_revisions`, `translation_requests`), the language list, the field registry and `translation:audit`. |
| 2. Engine and admin | Change tracking, the queue worker, memory reuse, the checker, the demo translator, and the admin screens (Overview, Review, All translations, Memory). |
| 4. On the website | `/bn` and `/zh-cn` show the published translations (never the ones waiting for review). A field with no translation stays in English. The header language menu links to them; a language not yet shown on the website is "Coming soon" for visitors and "Preview" for admins. |
| 3. Real translator | OpenAI (`TRANSLATION_DRIVER=openai`) through one shared API layer that follows the ITQAN API standard: retries with waits, time limits, a call log with tracking IDs, tokens and cost, a monthly budget, a circuit breaker, email alerts, a notice board, a connection test, and an on/off switch. See `API_STANDARD_TRANSLATION.md` and `API_INVENTORY.md`. |

## What gets translated

Every field of type text, textarea, html, lines or pairs in `config/landing.php` (home page sections and their items), the header and footer menus, and five site settings (tagline, description, address, main button text, copyright).

Never sent to the translator: links, images, icons, choices, phone numbers, technology names, and fields that are empty, hidden, or only numbers (for example `267+`). A field can be kept English only with `'translate' => false` in `config/landing.php`.

## How it behaves

- **Same English saved again, or only an image or order changed:** nothing happens.
- **English changed:** each language gets new work. If no translation exists yet, the result is published. If one exists, it stays live and the new one waits in **Review**.
- **Review buttons:** Keep existing, Accept & replace, Edit & replace. Each language is decided on its own.
- **English changed back to an earlier text, or the same text used elsewhere:** the saved translation is reused with no new translator call.
- **Every published version is kept.** Any older one can be put back with "Restore this version".
- **The translator is never called while visitors browse.**
- **Glossary (Admin > Translations > Glossary):** words never translated (brand, product and people's names). They are sent with every call; a machine translation that changes one is turned down, and saved memory that changes one is not reused. Hand-written translations are not checked. The page shows published translations that change a word, with **Translate again** (the new versions wait in Review). Adding or removing a word is recorded in the Translator's settings history.
- **Names kept as they are:** a short name, brand or web address (or a glossary word) that the translator leaves in English is accepted.
- **Numbers:** Bangla pages show Bangla digits (০-৯), the usual practice for Bangla (Unicode CLDR). Chinese and English keep 0-9. This happens when the page is shown, so numbers that are never translated (stats, step numbers) change too, and the counters count in Bangla. Web and email addresses, HTML and codes such as B2B, HTML5 or ISO9001 are left alone (`app/Support/LocalDigits.php`).

## Showing a language on the website

1. Sign in to the admin, then open `/bn` or `/zh-cn` (or pick the language in the header menu). A "Preview" bar shows that only admins can see it. Search engines are told not to list it.
2. Accept, edit or keep translations in **Review**. The page changes as soon as you accept.
3. When it is ready, tick **Show Bangla on the website** (or Chinese) in **Admin > Translations**. Visitors can then pick it in the language menu.

**Page wording** (form labels, buttons such as "Back to top", the contact form's thank-you and error messages, screen-reader labels) is listed in `config/ui_text.php` and used in the templates as `@ui('contact.name')`. It is translated like everything else and appears in **Admin > Translations > All translations**, group "Page wording". After a deploy that adds or changes wording, it is translated within about five minutes by the scheduler (or at once with `php artisan translation:backfill`). Insights stories (title, topic, summary and story text) are translated too, and appear at `/bn/insights` and `/zh-cn/insights`; their group is "Insights stories".

## Commands

Run these in the project folder.

| Command | What it does |
|---|---|
| `php artisan translation:audit` | Lists the fields to translate and a rough size. Changes nothing. |
| `php artisan translation:backfill --dry-run` | Shows what would be queued. Changes nothing. |
| `php artisan translation:backfill` | Queues every missing translation. Safe to run again. |
| `php artisan translation:backfill --locale=bn` | The same, for one language only. |
| `php artisan translation:status` | Counts per language: up to date, outdated, missing, waiting for review, queued, failed. |
| `php artisan translation:retry-failed` | Queues failed work again. |
| `php artisan translation:test-connection` | Checks the key and model. Free; translates nothing. |
| `php artisan translation:estimate` | Rough tokens and cost of everything still missing. Changes and sends nothing. |
| `php artisan translation:backfill --limit=10` | A small test batch: queues at most 10, then stops. |
| `php artisan translation:clear-fake` | Deletes the demo text made while trying the workflow. Run it before the first real run. |

## Trying it locally with the demo translator

Add these lines to your local `.env` (not `.env.example`):

```
TRANSLATION_ENABLED=true
TRANSLATION_DRIVER=fake
TRANSLATION_QUEUE_CONNECTION=sync
```

`sync` makes each translation straight away, so you need no background worker on your PC. The demo translator does not translate. It writes `[বাংলা ডেমো]` or `[中文演示]` in front of the English, so demo text is easy to spot. It is never reused once the real translator is on.

## Switching on the real translator (your PC first)

1. `php artisan migrate` (adds the API tables).
2. In `.env`: `TRANSLATION_DRIVER=openai`, `TRANSLATION_API_KEY=` your key, `TRANSLATION_API_MODEL=gpt-6-luna`. Then `php artisan config:clear`.
3. Admin › Translations › **Translator**: fill in Settings (owner, alert email, budget, the model's two prices from OpenAI's pricing page) and press **Test connection**.
4. `php artisan translation:clear-fake` removes the demo text.
5. `php artisan translation:estimate` shows the rough cost.
6. `php artisan translation:backfill --limit=10`, then check the 10 results in Admin › Translations and the cost on the Translator page.
7. When happy: `php artisan translation:backfill` for the rest.

If anything goes wrong it shows on the Translator page's notice board (and by email for serious problems). **Switch off** there stops all calls at once.

## On the live server

Leave `TRANSLATION_ENABLED=false` (the default) until the real translator has been checked on your PC; the live steps will be given separately (a queue worker is needed there). The deploy guide's normal `php artisan migrate --force` creates the tables and the three languages, and English edits are tracked from then on. Nothing is queued and nothing is sent anywhere.
