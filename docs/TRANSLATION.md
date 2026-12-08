# Website translation (Bangla and Chinese)

English is the original. Bangla (`bn`) and Simplified Chinese (`zh-CN`) copies are made in the background, saved for good in the database and approved in **Admin > Translations**. The translated home page is at `/bn` and `/zh-cn`. Visitors only see a language after it is switched on in Admin > Translations; until then a signed-in admin can preview it.

## What is built

| Step | What it does |
|---|---|
| 1. Foundation | 7 tables (`languages`, `translation_sources`, `translations`, `translation_memory`, `translation_suggestions`, `translation_revisions`, `translation_requests`), the language list, the field registry and `translation:audit`. |
| 2. Engine and admin | Change tracking, the queue worker, memory reuse, the checker, the demo translator, and the admin screens (Overview, Review, All translations, Memory). |
| 4. On the website | `/bn` and `/zh-cn` show the published translations (never the ones waiting for review). A field with no translation stays in English. The header language menu links to them; a language not yet shown on the website is "Coming soon" for visitors and "Preview" for admins. |
| 3. Real translator | Next: the OpenAI adapter, a small test batch, then the first full run after you approve the cost. |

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

## Showing a language on the website

1. Sign in to the admin, then open `/bn` or `/zh-cn` (or pick the language in the header menu). A "Preview" bar shows that only admins can see it. Search engines are told not to list it.
2. Accept, edit or keep translations in **Review**. The page changes as soon as you accept.
3. When it is ready, tick **Show Bangla on the website** (or Chinese) in **Admin > Translations**. Visitors can then pick it in the language menu.

Fixed words written in the page templates (form labels, "Back to top", the contact form messages) are still English. Insights stories are English only.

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
| `php artisan translation:clear-fake` | Deletes the demo text made while trying the workflow. Run it before the first real run. |

## Trying it locally with the demo translator

Add these lines to your local `.env` (not `.env.example`):

```
TRANSLATION_ENABLED=true
TRANSLATION_DRIVER=fake
TRANSLATION_QUEUE_CONNECTION=sync
```

`sync` makes each translation straight away, so you need no background worker on your PC. The demo translator does not translate. It writes `[বাংলা ডেমো]` or `[中文演示]` in front of the English, so demo text is easy to spot. It is never reused once the real translator is on.

## On the live server

Until step 3, leave `TRANSLATION_ENABLED=false` (the default). The deploy guide's normal `php artisan migrate --force` creates the tables and the three languages, and English edits are tracked from then on. Nothing is queued and nothing is sent anywhere.
