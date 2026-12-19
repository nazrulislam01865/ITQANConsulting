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

## Page wording

Fixed template wording lives in one config file (`config/ui_text.php`, set `translation.page_text.config` to `'ui_text'`):

```php
'leave' => ['apply_for_leave' => ['Apply for leave', 'leave page button']],
```

- `@ui('leave.apply_for_leave')` prints it by key.
- `@uit('leave', 'Apply for leave')`, or `Ui::t('leave', 'Apply for leave')` in PHP (`Itqan\TranslationEngine\Support\Ui`), builds the key from the text. If the key is missing, it prints the text as written.

## Glossary

Words the translator must keep as written. The first migration copies `translation.glossary` into the glossary table, or inserts nothing if the list is empty. After that, the glossary is edited in the admin.
