<?php

namespace Itqan\EventThemes;

use Illuminate\Support\Facades\Cache;
use Itqan\EventThemes\Models\ThemeSetting;
use Throwable;

/**
 * Site-wide motion: small, standard animations on the header, footer, buttons
 * and page. They are not tied to an event. The project lists the effects it
 * offers (config('event-themes.motion.effects'): a kind and its selectors);
 * the admin switches each on or off and picks the speed.
 *
 * Festive effects (snow, stars, petals, sparkles) are drawn over the page
 * during an event. The admin turns the whole set on or off, picks the density
 * and switches each effect on or off.
 *
 * Saved choices are one JSON setting:
 *   {"effects": {"footer_reveal": false}, "speed": "slow",
 *    "festive": {"on": true, "density": "normal", "kinds": {"snow": false}}}
 * An effect that was never switched either way uses its 'default'.
 */
class Motion
{
    public const SPEEDS = ['fast' => ['Fast', '.18s'], 'normal' => ['Normal', '.3s'], 'slow' => ['Slow', '.55s']];

    /** Festive density: how many of each effect's particles a screen gets (multiplied by the effect's count). */
    public const DENSITIES = ['light' => ['Light', 0.5], 'normal' => ['Normal', 1.0], 'full' => ['Full', 1.6]];

    /** The shapes the script draws. A festive effect names one. */
    public const SHAPES = ['dot', 'flake', 'star', 'petal', 'sparkle'];

    private const CACHE_KEY = 'event-themes:motion';

    /** Includes the project's effects, so a deploy that changes them never serves an old sheet. */
    private function cacheKey(): string
    {
        return self::CACHE_KEY . ':' . md5(json_encode(config('event-themes.motion')));
    }

    /** @return array<string,array{key:string,label:string,group:string,kind:string,targets:string,help:?string,default:bool}> */
    public function effects(): array
    {
        $effects = [];

        foreach ((array) config('event-themes.motion.effects', []) as $key => $effect) {
            $effect = (array) $effect;

            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]*$/', $key) || ! isset(EffectKinds::KINDS[$effect['kind'] ?? ''])) {
                continue;
            }

            $effects[$key] = [
                'key' => $key,
                'label' => (string) ($effect['label'] ?? ucfirst(str_replace('_', ' ', $key))),
                'group' => (string) ($effect['group'] ?? 'Page'),
                'kind' => (string) $effect['kind'],
                'targets' => (string) ($effect['targets'] ?? ''),
                'help' => isset($effect['help']) ? (string) $effect['help'] : null,
                'default' => (bool) ($effect['default'] ?? true),
            ];
        }

        return $effects;
    }

    /** @return array<string,array<string,array<string,mixed>>> group => effects */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->effects() as $key => $effect) {
            $groups[$effect['group']][$key] = $effect;
        }

        return $groups;
    }

    /** @return array{effects:array<string,bool>,speed:string} the saved choices */
    public function saved(): array
    {
        $saved = $this->savedJson();

        return [
            'effects' => array_map('boolval', (array) ($saved['effects'] ?? [])),
            'speed' => isset(self::SPEEDS[$saved['speed'] ?? '']) ? $saved['speed'] : (string) config('event-themes.motion.speed', 'normal'),
        ];
    }

    public function isOn(string $key): bool
    {
        $effect = $this->effects()[$key] ?? null;

        return $effect !== null && ($this->saved()['effects'][$key] ?? $effect['default']);
    }

    /**
     * The festive effects the project configures, cleaned: a shape the script
     * knows, readable colours and sizes.
     *
     * @return array<string,array{key:string,label:string,help:?string,shape:string,colors:list<string>,count:int,size:array{0:float,1:float},speed:array{0:float,1:float},sway:bool,spin:bool,twinkle:bool,default:bool}>
     */
    public function festiveEffects(): array
    {
        $effects = [];
        $range = fn ($value, array $default): array => is_array($value) && count($value) === 2
            ? [(float) $value[0], (float) $value[1]]
            : $default;

        foreach ((array) config('event-themes.festive.effects', []) as $key => $effect) {
            $effect = (array) $effect;

            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]*$/', $key) || ! in_array($effect['shape'] ?? '', self::SHAPES, true)) {
                continue;
            }

            $colors = array_values(array_filter(array_map(fn ($color) => Areas::hex($color), (array) ($effect['colors'] ?? []))));

            $effects[$key] = [
                'key' => $key,
                'label' => (string) ($effect['label'] ?? ucfirst($key)),
                'help' => isset($effect['help']) ? (string) $effect['help'] : null,
                'shape' => (string) $effect['shape'],
                'colors' => $colors !== [] ? $colors : ['#ffffff'],
                'count' => max(1, min(300, (int) ($effect['count'] ?? 30))),
                'size' => $range($effect['size'] ?? null, [2.0, 4.0]),
                'speed' => $range($effect['speed'] ?? null, [0.3, 1.0]),
                'sway' => (bool) ($effect['sway'] ?? false),
                'spin' => (bool) ($effect['spin'] ?? false),
                'twinkle' => (bool) ($effect['twinkle'] ?? false),
                'default' => (bool) ($effect['default'] ?? true),
            ];
        }

        return $effects;
    }

    /** @return array{on:bool,density:string,kinds:array<string,bool>} the festive choices */
    public function festive(): array
    {
        $saved = $this->savedJson();
        $festive = is_array($saved['festive'] ?? null) ? $saved['festive'] : [];
        $density = (string) ($festive['density'] ?? config('event-themes.festive.density', 'normal'));

        return [
            'on' => array_key_exists('on', $festive) ? (bool) $festive['on'] : (bool) config('event-themes.festive.enabled', true),
            'density' => isset(self::DENSITIES[$density]) ? $density : 'normal',
            'kinds' => array_map('boolval', (array) ($festive['kinds'] ?? [])),
        ];
    }

    /** Whether an effect is switched on in the admin (the whole set is checked by festiveFor()). */
    public function festiveKindOn(string $kind, ?array $festive = null): bool
    {
        $effect = $this->festiveEffects()[$kind] ?? null;
        $festive ??= $this->festive();

        return $effect !== null && ($festive['kinds'][$kind] ?? $effect['default']);
    }

    /**
     * The effects an event can pick, as key => label (the ones switched on in the admin).
     *
     * @return array<string,string>
     */
    public function festiveOptions(): array
    {
        $festive = $this->festive();
        $options = [];

        foreach ($this->festiveEffects() as $key => $effect) {
            if ($this->festiveKindOn($key, $festive)) {
                $options[$key] = $effect['label'];
            }
        }

        return $options;
    }

    /**
     * What the page needs to draw a festive effect, or null when it is off
     * (the whole set, or this effect, is switched off in the admin).
     *
     * @return array<string,mixed>|null
     */
    public function festiveFor(string $kind): ?array
    {
        $festive = $this->festive();
        $effect = $this->festiveEffects()[$kind] ?? null;

        if ($effect === null || ! $festive['on'] || ! $this->festiveKindOn($kind, $festive)) {
            return null;
        }

        return [
            'shape' => $effect['shape'],
            'colors' => $effect['colors'],
            'count' => $effect['count'],
            'size' => $effect['size'],
            'speed' => $effect['speed'],
            'sway' => $effect['sway'],
            'spin' => $effect['spin'],
            'twinkle' => $effect['twinkle'],
            'density' => self::DENSITIES[$festive['density']][1],
        ];
    }

    /** The script that draws festive effects, served by the module. */
    public static function ambientScript(): string
    {
        return dirname(__DIR__) . '/resources/js/ambient.js';
    }

    /**
     * @param array<string,bool> $on keys of the effects switched on
     * @param array{on?:bool,density?:string,kinds?:array<int,string>} $festive
     */
    public function save(array $on, string $speed, array $festive = []): void
    {
        $effects = [];

        foreach (array_keys($this->effects()) as $key) {
            $effects[$key] = in_array($key, $on, true);
        }

        $kinds = [];

        foreach (array_keys($this->festiveEffects()) as $key) {
            $kinds[$key] = in_array($key, (array) ($festive['kinds'] ?? []), true);
        }

        $density = (string) ($festive['density'] ?? 'normal');

        ThemeSetting::put('motion', json_encode([
            'effects' => $effects,
            'speed' => isset(self::SPEEDS[$speed]) ? $speed : 'normal',
            'festive' => [
                'on' => (bool) ($festive['on'] ?? false),
                'density' => isset(self::DENSITIES[$density]) ? $density : 'normal',
                'kinds' => $kinds,
            ],
        ]));

        $this->forget();
    }

    public function forget(): void
    {
        Cache::store(config('event-themes.cache_store'))->forget($this->cacheKey());
    }

    /**
     * The stylesheet and its version, or null when no effect is on. Worked out
     * once and remembered until a choice is saved, so a page costs no extra query.
     *
     * @return array{css:string,version:string}|null
     */
    public function sheet(): ?array
    {
        if (! config('event-themes.motion.enabled', true) || ! config('event-themes.enabled', true)) {
            return null;
        }

        try {
            $sheet = Cache::store(config('event-themes.cache_store'))->rememberForever($this->cacheKey(), fn () => $this->build() ?? ['css' => '', 'version' => '']);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return $sheet['css'] === '' ? null : $sheet;
    }

    /** The saved JSON, or an empty array when nothing is saved or it cannot be read. @return array<string,mixed> */
    private function savedJson(): array
    {
        try {
            $saved = json_decode((string) ThemeSetting::value('motion', ''), true);
        } catch (Throwable) {
            $saved = null;
        }

        return is_array($saved) ? $saved : [];
    }

    /** @return array{css:string,version:string}|null */
    private function build(): ?array
    {
        $saved = $this->saved();
        $rules = [];

        foreach ($this->effects() as $key => $effect) {
            if ($saved['effects'][$key] ?? $effect['default']) {
                $rules[] = '/* ' . $effect['label'] . ' */' . "\n" . EffectKinds::css($effect['kind'], $effect['targets']);
            }
        }

        $rules = array_filter($rules, fn ($rule) => trim(explode("\n", $rule, 2)[1] ?? '') !== '');

        if ($rules === []) {
            return null;
        }

        // Inside the media query, so a visitor who asks for less motion gets none of it.
        $css = "/* Motion (Admin > Event themes > Motion) */\n@media (prefers-reduced-motion: no-preference) {\n"
            . ':root { --motion-speed: ' . self::SPEEDS[$saved['speed']][1] . "; }\n"
            . implode("\n", $rules) . "\n}\n";

        return ['css' => $css, 'version' => substr(md5($css), 0, 10)];
    }
}
