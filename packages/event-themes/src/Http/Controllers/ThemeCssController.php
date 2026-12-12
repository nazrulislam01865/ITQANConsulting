<?php

namespace Itqan\EventThemes\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Itqan\EventThemes\CssGenerator;
use Itqan\EventThemes\Models\ThemeEvent;

/**
 * One event's stylesheet. The page links it with ?v=<version>, which changes
 * with every save, so a browser may keep a copy for a year.
 */
class ThemeCssController extends Controller
{
    public function __invoke(Request $request, int $event, CssGenerator $css): Response
    {
        $theme = ThemeEvent::query()->with('preset')->find($event);

        abort_if($theme === null, 404);

        $current = $request->query('v') === $theme->version();

        return response($css->generate($theme), 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => $current ? 'public, max-age=31536000, immutable' : 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
