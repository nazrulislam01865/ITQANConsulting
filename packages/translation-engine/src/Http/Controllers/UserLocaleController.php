<?php

namespace Itqan\TranslationEngine\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Itqan\TranslationEngine\UserLocale;

/**
 * Saves the signed-in user's language ("user" mode). The form posts "locale"
 * (a language code); route('translation-engine.locale.update').
 */
class UserLocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', 'string', 'max:35']]);
        abort_unless(UserLocale::choosable($data['locale']), 422, 'This language cannot be chosen.');

        $user = $request->user();
        $user->forceFill([UserLocale::column() => $data['locale']])->save();
        app()->setLocale($data['locale']);

        return back();
    }
}
