# itqan/translation-engine

Plug-in translation engine for Laravel. It tracks the source text, translates it in the background with AI, keeps translations in the database, and has its own admin screens for review.

## Requirements

- PHP 8.3+ with the `intl` and `mbstring` extensions
- Laravel 12 or 13
- `itqan/api-gateway` (the translator calls go through it)
- A `users` table: several tables have `created_by` / `updated_by` foreign keys to `users.id`
- A queue connection. `sync` works without a worker; any other connection needs `php artisan queue:work`.

## Install

```bash
composer require itqan/translation-engine
php artisan translation:install          # add --layout to publish the plain layout too
```

`translation:install` checks the extensions and dependencies, publishes `config/translation.php` and `config/ui_text.php`, runs the migrations, and prints what is left to do:

1. **Access.** Set `translation.admin.middleware` to your admin login, for example `['web', 'auth', 'can:manage-translations']`, and define that permission.
2. **Menu link.** `route('translation-engine.index')` (the address is `translation.admin.prefix`, `admin/translations` by default). Nothing needs an `/admin` page: `translation.admin.home` is only the "Back to admin" link in the plain layout, and `null` hides it.
3. **Layout.** Set `translation.admin.layout` to your admin layout.
4. **Turn it on.** `TRANSLATION_ENABLED=true`, then `php artisan config:clear`.

### Layout contract

The layout the screens extend must:

- `@yield('title')` and `@yield('content')`
- print `@stack('styles')` in the head and `@stack('scripts')` before `</body>`

The screens bring their own stylesheet and wrap their output in `<div class="tr-root tr-content">`, so they need nothing else from the layout.

## Admin look

`translation.admin.stylesheet` (default `true`) adds a small neutral stylesheet. It takes its colours from CSS variables and inherits the host's font:

```css
:root { --brand: #0f766e; --text: #111827; --muted: #6b7280; --border: #e5e7eb; --background: #fff; --surface: #f9fafb; }
```

Set it to `false` when the project styles the `.btn`, `.card`, `.tr-*` and `.api-*` classes itself.

`translation.admin.show_help` (default `true`) shows the explanatory paragraph at the top of each screen.

### Tab and filter swap

Tabs and filters replace only the page content instead of reloading. The part that is swapped is `translation.admin.content_selector` (default `.tr-content`). If it isn't found, the script tries `.tr-content`, then `.content`, then falls back to a normal page load. `translation.admin.menu_selector` (default `null`) names a menu whose links and counts are refreshed after a swap, for example `.sidebar-nav`.

## Language of a request

`translation.locale.mode`:

- `url` (default): the language is the first part of the address (`/fr`, `/zh-cn`). For public sites.
- `user`: the signed-in user's own choice. Add a `locale` column (or the column named in `translation.locale.user_column`) to `users`, add the `translation.user-locale` middleware to the `web` group, and post the choice:

```blade
<form method="POST" action="{{ route('translation-engine.locale.update') }}">
  @csrf
  <select name="locale" onchange="this.form.submit()">
    @foreach(\Itqan\TranslationEngine\UserLocale::choices() as $code => $name)
      <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $name }}</option>
    @endforeach
  </select>
</form>
```

Only the source language and languages switched on for users can be chosen.

## Whole-page translation (nothing to wrap)

For apps with many screens, turn on `translation.auto` (`TRANSLATION_AUTO=true`). It works the way tools like Weglot work, plus a build-time scan like i18next-parser:

1. **Find the text:** `php artisan translation:scan` reads every Blade template (text between tags, plus `placeholder`, `title`, `alt`, `aria-label` and button values) and every `__()`, `trans()`, `@lang()` and flash message (`->with('status', '…')`) in `app/` and `resources/views`. Each new text becomes a "Screen text" source and is queued for translation. Use `--dry-run` to only list what would be added, and `--prune` to switch off text that has gone. Run it after each deploy, or set `auto.scan_on_schedule`.
2. **Translate on the server:** the `TranslatePage` middleware, added to the `web` group, replaces each text in the HTML with its published translation. The page arrives already translated, so there's no flash of English and it works without JavaScript. It changes only the text, never the markup, so Alpine (`@click`), Livewire (`wire:`) and components keep working.
3. **Livewire and JavaScript:** Livewire update responses are translated the same way. A small script added before `</body>` translates text that JavaScript inserts later. It fetches a cached dictionary from `/translation/dictionary/{locale}` and watches the page with a `MutationObserver`.

Numbers are kept apart: "Showing 1 to 25 of 340" and "Showing 26 to 50 of 340" are one text, "Showing {n_a} to {n_b} of {n_c}", translated once.

**Keep something as it is:** add `translate="no"`, `class="notranslate"` or `data-no-translate` to names, codes and user data. Scripts, styles, `textarea`, `pre`, `code` and `svg` are always left alone, and so are the engine's own admin screens.

**Text built at runtime:** with `auto.discover` set to `auth` or `always`, text first seen on a source-language page (and reported by the script after Livewire changes) is added too. The default, `scan`, only adds what the scan finds, so data shown on pages (names, addresses) is never sent to the translator.

**Known limit:** each text node is one piece, so `Click <b>here</b> to start` is three pieces. Write such sentences as one text where wording matters, or use `@ui` for them.

## Page wording

Fixed template wording lives in one config file (`config/ui_text.php`, set `translation.page_text.config` to `'ui_text'`):

```php
'leave' => ['apply_for_leave' => ['Apply for leave', 'leave page button']],
```

- `@ui('leave.apply_for_leave')` prints it by key.
- `@uit('leave', 'Apply for leave')`, or `Ui::t('leave', 'Apply for leave')` in PHP (`Itqan\TranslationEngine\Support\Ui`), builds the key from the text. If the key is missing, it prints the text as written.

## Glossary

Words the translator must keep as written. The first migration copies `translation.glossary` into the glossary table, or inserts nothing if the list is empty. After that, the glossary is edited in the admin.
