<?php

namespace Itqan\TranslationEngine\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\UserLocale;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-user language (config translation.locale.mode = "user"): sets the app
 * language from the signed-in user's saved choice. Guests, and a choice that is
 * not (or no longer) a language shown to users, get the source language.
 * Does nothing in "url" mode, so it is safe to leave in the web group.
 */
class SetUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (UserLocale::enabled()) {
            app()->setLocale(UserLocale::for($request->user()) ?? Languages::source());
        }

        return $next($request);
    }
}
