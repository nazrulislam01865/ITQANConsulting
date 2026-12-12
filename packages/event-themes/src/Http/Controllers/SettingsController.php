<?php

namespace Itqan\EventThemes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Itqan\EventThemes\Areas;
use Itqan\EventThemes\Models\ThemeSetting;
use Itqan\EventThemes\ThemeResolver;

/** Admin: pause every event at once, and see the module's settings from the config file. */
class SettingsController extends Controller
{
    public function show(Areas $areas): View
    {
        return view('event-themes::admin.settings', [
            'paused' => ThemeSetting::paused(),
            'areas' => $areas->all(),
        ]);
    }

    public function update(Request $request, ThemeResolver $resolver): RedirectResponse
    {
        ThemeSetting::put('paused', $request->boolean('paused') ? '1' : '0');
        $resolver->forget();

        return back()->with('event_status', $request->boolean('paused')
            ? 'All event themes are paused. The website shows its normal design.'
            : 'Event themes are on again. Scheduled events show at their times.');
    }
}
