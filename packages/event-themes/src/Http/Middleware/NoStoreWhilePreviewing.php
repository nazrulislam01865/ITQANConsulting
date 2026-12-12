<?php

namespace Itqan\EventThemes\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Itqan\EventThemes\ThemeResolver;
use Symfony\Component\HttpFoundation\Response;

/** While an admin previews an event, their pages are sent with no-store, so no cache keeps the preview. */
class NoStoreWhilePreviewing
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->hasSession() && $request->session()->has(ThemeResolver::PREVIEW_KEY)) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
