<?php

namespace Itqan\EventThemes;

use Illuminate\Support\HtmlString;
use Itqan\EventThemes\Models\ThemeEvent;
use Itqan\TranslationEngine\TranslationResolver;
use Throwable;

/**
 * What a project's templates use. Every method is safe to call when no event
 * is on: it returns nothing, and the page shows its normal design.
 *
 *   EventTheme::current()                 the event shown, or null
 *   EventTheme::image('hero', 'desktop')  address of an event image, or null
 *   EventTheme::focus('hero', 'desktop')  "70% 40%" focus point, or null
 *   EventTheme::color('header', 'background')
 */
class EventTheme
{
    public static function current(): ?ThemeEvent
    {
        return app(ThemeResolver::class)->current();
    }

    public static function values(): ?ThemeValues
    {
        $event = self::current();

        return $event ? ThemeValues::for($event) : null;
    }

    public static function image(string $area, string $slot): ?string
    {
        return self::values()?->imageUrl($area, $slot);
    }

    public static function focus(string $area, string $slot): ?string
    {
        return self::values()?->focus($area, $slot);
    }

    public static function color(string $area, string $role): ?string
    {
        return self::values()?->color($area, $role);
    }

    /** Shows the greeting bar: the bar is on and the event has a message. */
    public static function hasBar(): bool
    {
        $event = self::current();

        return $event !== null && config('event-themes.bar.enabled', true) && trim((string) self::translated($event)->message) !== '';
    }

    /** For the <html> tag: ` data-event-theme="ramadan-2027" data-event-bar`. */
    public static function attributes(): HtmlString
    {
        $event = self::current();

        if (! $event) {
            return new HtmlString('');
        }

        $attribute = app(CssGenerator::class)->attribute();
        $html = ' ' . $attribute . '="' . e($event->slug ?: 'event') . '"';

        if (self::hasBar()) {
            $html .= ' data-event-bar';
        }

        return new HtmlString($html);
    }

    /** For <head>, after the site's own stylesheets: the theme stylesheet, and the bar's "closed before" check. */
    public static function head(): HtmlString
    {
        $html = self::motionLink();
        $event = self::current();

        if (! $event) {
            return new HtmlString($html);
        }

        $html .= '<link rel="stylesheet" href="' . e(route('event-themes.css', ['event' => $event->id, 'v' => $event->version()])) . '">';

        if (self::hasBar() && $event->bar_dismissible) {
            // Before the first paint, so a closed bar never flashes and the page does not jump.
            $html .= '<script>try{if(localStorage.getItem(' . json_encode(self::barKey($event)) . ')==="closed")document.documentElement.removeAttribute("data-event-bar")}catch(e){}</script>';
        }

        return new HtmlString($html);
    }

    /**
     * The festive effect for this page: a script and the element it reads its
     * settings from. Empty when no event shows one, or the admin has it off.
     */
    public static function ambient(): HtmlString
    {
        $kind = self::values()?->ambient();
        $settings = $kind ? app(Motion::class)->festiveFor($kind) : null;

        if ($settings === null) {
            return new HtmlString('');
        }

        $version = substr(md5_file(Motion::ambientScript()) ?: '', 0, 10);

        return new HtmlString(
            '<div data-event-ambient="' . e(json_encode($settings)) . '" hidden></div>'
            . '<script src="' . e(route('event-themes.ambient-js', ['v' => $version])) . '" defer></script>'
        );
    }

    /** The site-wide motion stylesheet, when any effect is on (Admin > Event themes > Motion). */
    private static function motionLink(): string
    {
        $sheet = app(Motion::class)->sheet();

        return $sheet ? '<link rel="stylesheet" href="' . e(route('event-themes.motion-css', ['v' => $sheet['version']])) . '">' : '';
    }

    /** The greeting bar (and, for an admin previewing, the preview note). */
    public static function bar(): HtmlString
    {
        $event = self::current();

        if (! $event) {
            return new HtmlString('');
        }

        try {
            return new HtmlString(view('event-themes::components.bar', [
                'event' => self::translated($event),
                'showBar' => self::hasBar(),
                'storageKey' => self::barKey($event),
                'icons' => (array) config('event-themes.bar.icons', []),
                'preview' => app(ThemeResolver::class)->isPreview(),
            ])->render());
        } catch (Throwable $e) {
            report($e);

            return new HtmlString('');
        }
    }

    /**
     * The event's banner picture, across the page under the header. Empty when
     * no event shows, or the event (and its preset) has no banner picture.
     */
    public static function banner(): HtmlString
    {
        $event = self::current();
        $desktop = $event && config('event-themes.banner.enabled', true) ? self::image('banner', 'desktop') : null;

        if (! $desktop) {
            return new HtmlString('');
        }

        try {
            return new HtmlString(view('event-themes::components.banner', [
                'event' => self::translated($event),
                'desktop' => $desktop,
                'mobile' => self::image('banner', 'mobile'),
                'size' => (array) config('event-themes.banner.desktop', []),
                'mobileSize' => (array) config('event-themes.banner.mobile', []),
            ])->render());
        } catch (Throwable $e) {
            report($e);

            return new HtmlString('');
        }
    }

    public static function barKey(ThemeEvent $event): string
    {
        return 'event-theme-bar-' . $event->id;
    }

    /** The greeting in the page's language, when the project uses the translation engine. */
    private static function translated(ThemeEvent $event): ThemeEvent
    {
        if (! class_exists(TranslationResolver::class)) {
            return $event;
        }

        return app(ThemeResolver::class)->remember('translated:' . $event->id, static function () use ($event): ThemeEvent {
            try {
                return app(TranslationResolver::class)->apply(clone $event);
            } catch (Throwable) {
                return $event;
            }
        });
    }
}
