<?php

namespace Itqan\EventThemes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Itqan\EventThemes\EffectKinds;
use Itqan\EventThemes\Motion;

/** Admin: switch the site's standard animations on or off, and the stylesheet they are served in. */
class MotionController extends Controller
{
    public function show(Motion $motion): View
    {
        return view('event-themes::admin.motion', [
            'groups' => $motion->groups(),
            'saved' => $motion->saved(),
            'speeds' => Motion::SPEEDS,
            'kinds' => EffectKinds::KINDS,
            'enabled' => (bool) config('event-themes.motion.enabled', true),
            'festive' => $motion->festive(),
            'festiveEffects' => $motion->festiveEffects(),
            'densities' => Motion::DENSITIES,
        ]);
    }

    public function update(Request $request, Motion $motion): RedirectResponse
    {
        $data = $request->validate([
            'effects' => ['nullable', 'array'],
            'effects.*' => ['string'],
            'speed' => ['required', 'in:' . implode(',', array_keys(Motion::SPEEDS))],
            'festive_density' => ['required', 'in:' . implode(',', array_keys(Motion::DENSITIES))],
            'festive_kinds' => ['nullable', 'array'],
            'festive_kinds.*' => ['string', 'in:' . implode(',', array_keys($motion->festiveEffects()))],
        ]);

        $motion->save((array) ($data['effects'] ?? []), $data['speed'], [
            'on' => $request->boolean('festive_on'),
            'density' => $data['festive_density'],
            'kinds' => (array) ($data['festive_kinds'] ?? []),
        ]);

        return back()->with('event_status', 'Motion saved. Open the website and refresh to see it.');
    }

    /** Public: /event-themes/motion.css. The page links it with ?v=<version>, so a browser may keep it for a year. */
    public function css(Request $request, Motion $motion): Response
    {
        $sheet = $motion->sheet();

        abort_if($sheet === null, 404);

        return response($sheet['css'], 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => $request->query('v') === $sheet['version'] ? 'public, max-age=31536000, immutable' : 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
