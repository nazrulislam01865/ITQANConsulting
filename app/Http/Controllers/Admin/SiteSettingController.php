<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteSettingsRequest;
use App\Models\SiteSetting;
use App\Services\Admin\SiteSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SiteSettingController extends Controller
{
    /** Where the header button can go (saved as a route name; "contact" opens the enquiry form at /#contact). */
    public const CTA_TARGETS = [
        'contact' => 'Enquiry form on the home page (/#contact)',
        'insights.index' => 'Insights page (/insights)',
        'home' => 'Top of the home page',
    ];

    public function edit(): View
    {
        return view('admin.site-settings.edit', [
            'settings' => SiteSetting::current(),
            'ctaTargets' => self::CTA_TARGETS,
        ]);
    }

    public function update(SiteSettingsRequest $request, SiteSettingsService $service): RedirectResponse
    {
        $data = $request->safe()->except('logo', 'favicon', 'pronunciation_audio', 'remove_logo', 'remove_favicon', 'remove_pronunciation_audio');
        $service->update(
            $data,
            $request->file('logo'),
            $request->file('favicon'),
            $request->file('pronunciation_audio'),
            [
                'logo' => $request->boolean('remove_logo'),
                'favicon' => $request->boolean('remove_favicon'),
                'pronunciation_audio' => $request->boolean('remove_pronunciation_audio'),
            ],
        );

        return redirect()->route('admin.site-settings.edit')->with('success', 'Site settings saved.');
    }

}
