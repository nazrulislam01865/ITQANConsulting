<?php

namespace Itqan\EventThemes\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Itqan\EventThemes\Motion;

/** Public: /event-themes/ambient.js, the script that draws festive effects. Versioned by its address. */
class AmbientController extends Controller
{
    public function js(Request $request): Response
    {
        $file = Motion::ambientScript();

        abort_unless(is_file($file), 404);

        $current = substr(md5_file($file) ?: '', 0, 10) === $request->query('v');

        return response((string) file_get_contents($file), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => $current ? 'public, max-age=31536000, immutable' : 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
