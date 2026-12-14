<?php

namespace Itqan\EventThemes;

use InvalidArgumentException;

/**
 * The page areas a project declares in config('event-themes.areas'), read
 * once and put in one shape. The greeting bar is added as the area "bar".
 *
 * @phpstan-type Color array{label:string,default:?string,rules:array<string,array<string,string>>,var:?string}
 * @phpstan-type Area array{key:string,label:string,group:string,help:?string,colors:array<string,Color>,images:array<string,array<string,mixed>>,art:?array<string,mixed>,strength:?array{label:string,default:int}}
 */
class Areas
{
    /** @var array<string,Area>|null */
    private ?array $areas = null;

    /** @return array<string,Area> */
    public function all(): array
    {
        return $this->areas ??= $this->read();
    }

    /** @return Area|null */
    public function find(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    /** @return array<string,array<string,Area>> group label => areas, in config order */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->all() as $key => $area) {
            $groups[$area['group']][$key] = $area;
        }

        return $groups;
    }

    /** The CSS variable of an area's colour role or setting: --ev-header-background. */
    public static function variable(string $area, string $name): string
    {
        $prefix = trim((string) config('event-themes.variable_prefix', 'ev'), '-') ?: 'ev';

        return '--' . $prefix . '-' . str_replace('_', '-', $area) . '-' . str_replace('_', '-', $name);
    }

    /** The normal design's colour of "area.role", if the project gave one. */
    public function defaultColor(string $path): ?string
    {
        [$area, $role] = array_pad(explode('.', $path, 2), 2, '');

        return $this->all()[$area]['colors'][$role]['default'] ?? null;
    }

    /** @return array<string,Area> */
    private function read(): array
    {
        $areas = [];
        $declared = (array) config('event-themes.areas', []);

        if (config('event-themes.banner.enabled', true)) {
            $desktop = (array) config('event-themes.banner.desktop', []);
            $mobile = (array) config('event-themes.banner.mobile', []);

            $declared = ['banner' => array_replace_recursive([
                'label' => 'Event banner',
                'group' => 'Event banner',
                'help' => 'A picture across the page, under the header, for this event only. Leave it empty for no banner. It links to the event’s link when one is set.',
                'images' => [
                    'desktop' => ['label' => 'Desktop banner', 'width' => (int) ($desktop['width'] ?? 1920), 'height' => (int) ($desktop['height'] ?? 480)],
                    'mobile' => ['label' => 'Mobile banner', 'width' => (int) ($mobile['width'] ?? 900), 'height' => (int) ($mobile['height'] ?? 600), 'help' => 'Optional. Without it, phones show the desktop banner.'],
                ],
            ], (array) ($declared['banner'] ?? []))] + $declared;
        }

        if (config('event-themes.bar.enabled', true)) {
            $declared = ['bar' => array_replace_recursive([
                'label' => 'Greeting bar',
                'group' => 'Greeting bar',
                'colors' => (array) config('event-themes.bar.colors', []),
            ], (array) ($declared['bar'] ?? []))] + $declared;
        }

        foreach ($declared as $key => $area) {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
                throw new InvalidArgumentException("Event themes: area names use small letters, numbers and _ (\"{$key}\").");
            }

            $area = (array) $area;
            $colors = [];

            foreach ((array) ($area['colors'] ?? []) as $role => $color) {
                $color = is_string($color) ? ['label' => $color] : (array) $color;
                $rules = [];

                foreach ((array) ($color['rules'] ?? []) as $selector => $property) {
                    $rules[(string) $selector] = is_array($property)
                        ? array_map('strval', $property)
                        : array_fill_keys(array_map('trim', explode(',', (string) $property)), '{value}');
                }

                $colors[(string) $role] = [
                    'label' => (string) ($color['label'] ?? ucfirst(str_replace('_', ' ', (string) $role))),
                    'default' => self::hex($color['default'] ?? null),
                    'rules' => $rules,
                    'var' => isset($color['var']) && str_starts_with((string) $color['var'], '--') ? (string) $color['var'] : null,
                ];
            }

            $images = [];

            foreach ((array) ($area['images'] ?? []) as $slot => $image) {
                $images[(string) $slot] = array_merge(['label' => ucfirst((string) $slot), 'width' => 1600, 'height' => 900, 'focus' => false, 'help' => null, 'cover' => null], (array) $image);
            }

            $art = null;

            if (isset($area['art']) && is_array($area['art']) && ! empty($area['art']['target'])) {
                $art = array_merge(['label' => 'Decoration image', 'width' => 800, 'height' => 800, 'mode' => 'side', 'help' => null], $area['art']);
                $art['mode'] = $art['mode'] === 'pattern' ? 'pattern' : 'side';
                // Side: the decoration's width. Pattern: the size of one tile.
                $art['size'] ??= $art['mode'] === 'pattern' ? '280px' : 'min(40%, 520px)';
            }

            $strength = isset($area['strength']) && is_array($area['strength'])
                ? ['label' => (string) ($area['strength']['label'] ?? 'Strength'), 'default' => max(0, min(100, (int) ($area['strength']['default'] ?? 50)))]
                : null;

            $areas[$key] = [
                'key' => $key,
                'label' => (string) ($area['label'] ?? ucfirst(str_replace('_', ' ', $key))),
                'group' => (string) ($area['group'] ?? 'Page'),
                'help' => isset($area['help']) ? (string) $area['help'] : null,
                'colors' => $colors,
                'images' => $images,
                'art' => $art,
                'strength' => $strength,
            ];
        }

        return $areas;
    }

    /** #abc or #aabbcc (lower case), else null. */
    public static function hex(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = strtolower(trim($value));

        if (preg_match('/^#([0-9a-f]{3})$/', $value, $m)) {
            return '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
        }

        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : null;
    }
}
