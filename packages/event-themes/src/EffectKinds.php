<?php

namespace Itqan\EventThemes;

/**
 * The motion effects the module knows how to draw. A project does not write
 * animation CSS: it names a kind and the selectors it applies to
 * (config('event-themes.motion.effects')).
 *
 * Rules every kind follows:
 * - only transform, translate, scale and opacity move (they run on the
 *   graphics card, so they stay smooth);
 * - everything is inside "prefers-reduced-motion: no-preference": a visitor
 *   who asks for less motion gets none of it;
 * - scroll-linked kinds (reveal, scroll-shadow, progress) need no JavaScript
 *   and are wrapped in @supports, so a browser without scroll-driven
 *   animations simply shows the normal page.
 */
class EffectKinds
{
    public const KINDS = [
        'underline' => 'A line draws under the link on hover or keyboard focus',
        'slide' => 'The link slides a few pixels toward its end on hover',
        'grow' => 'The item grows slightly on hover',
        'shine' => 'A soft sheen sweeps across the button on hover',
        'reveal' => 'Fades and rises into place as it scrolls into view',
        'scroll-shadow' => 'A soft shadow appears under the header once the page scrolls',
        'progress' => 'A thin bar at the very top fills as the page is read',
    ];

    public static function css(string $kind, string $targets): string
    {
        $list = CssGenerator::split($targets);

        if ($list === [] || ! isset(self::KINDS[$kind])) {
            return '';
        }

        $each = fn (string $suffix = '') => implode(', ', array_map(fn ($t) => $t . $suffix, $list));
        $hover = fn (string $after = '') => $each(':hover' . $after) . ', ' . $each(':focus-visible' . $after);

        return match ($kind) {
            'underline' => $each() . ' { background: linear-gradient(currentColor, currentColor) no-repeat 0 100% / 0 1.5px; transition: background-size var(--motion-speed) var(--ease-out, ease); }'
                . "\n" . '[dir="rtl"] ' . implode(', [dir="rtl"] ', $list) . ' { background-position: 100% 100%; }'
                . "\n" . $hover() . ' { background-size: 100% 1.5px; }',
            'slide' => $each() . ' { transition: translate var(--motion-speed) var(--ease-out, ease); }'
                . "\n" . $hover() . ' { translate: 5px 0; }'
                . "\n" . '[dir="rtl"] ' . implode(':hover, [dir="rtl"] ', $list) . ':hover { translate: -5px 0; }',
            'grow' => $each() . ' { transition: scale var(--motion-speed) var(--ease-out, ease); }'
                . "\n" . $hover() . ' { scale: 1.12; }',
            'shine' => $each() . ' { position: relative; overflow: hidden; isolation: isolate; }'
                . "\n" . $each('::after') . ' { content: ""; position: absolute; inset: 0; z-index: 1; background: linear-gradient(105deg, transparent 35%, rgba(255, 255, 255, .38) 50%, transparent 65%); transform: translateX(-120%); transition: transform calc(var(--motion-speed) * 2.4) var(--ease-out, ease); pointer-events: none; }'
                . "\n" . $each(':hover::after') . ' { transform: translateX(120%); }',
            'reveal' => '@supports (animation-timeline: view()) {' . "\n"
                . $each() . ' { animation: event-themes-reveal linear both; animation-timeline: view(); animation-range: entry 0% entry 70%; }' . "\n"
                . '@keyframes event-themes-reveal { from { opacity: 0; transform: translateY(26px); } to { opacity: 1; transform: none; } }' . "\n}",
            'scroll-shadow' => '@supports (animation-timeline: scroll()) {' . "\n"
                . $each('::after') . ' { content: ""; position: absolute; inset: 100% 0 auto; height: 20px; background: linear-gradient(rgba(0, 0, 0, .4), transparent); opacity: 0; pointer-events: none; animation: event-themes-shadow linear both; animation-timeline: scroll(root); animation-range: 0 160px; }' . "\n"
                . '@keyframes event-themes-shadow { to { opacity: 1; } }' . "\n}",
            'progress' => '@supports (animation-timeline: scroll()) {' . "\n"
                . 'html::after { content: ""; position: fixed; inset: 0 0 auto; z-index: 9; height: 3px; background: var(--event-themes-progress, var(--blue, #18b8ff)); transform: scaleX(0); transform-origin: 0 50%; pointer-events: none; animation: event-themes-progress linear both; animation-timeline: scroll(root); }' . "\n"
                . 'html[dir="rtl"]::after { transform-origin: 100% 50%; }' . "\n"
                . '@keyframes event-themes-progress { to { transform: scaleX(1); } }' . "\n}",
        };
    }
}
