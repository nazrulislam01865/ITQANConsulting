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
 * Saved choices are one JSON setting: {"effects": {"footer_reveal": false}, "speed": "slow"}.
 * An effect that was never switched either way uses its 'default'.
 */
class Motion
{
    public const SPEEDS = ['fast' => ['Fast', '.18s'], 'normal' => ['Normal', '.3s'], 'slow' => ['Slow', '.55s']];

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
        try {
            $saved = json_decode((string) ThemeSetting::value('motion', ''), true);
        } catch (Throwable) {
            $saved = null;
        }

        $saved = is_array($saved) ? $saved : [];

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

    public function save(array $on, string $speed): void
    {
        $effects = [];

        foreach (array_keys($this->effects()) as $key) {
            $effects[$key] = in_array($key, $on, true);
        }

        ThemeSetting::put('motion', json_encode(['effects' => $effects, 'speed' => isset(self::SPEEDS[$speed]) ? $speed : 'normal']));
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
