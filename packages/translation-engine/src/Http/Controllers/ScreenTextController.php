<?php

namespace Itqan\TranslationEngine\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\ScreenText\Dictionary;

/**
 * The screen-text dictionary for the browser script, and the address where
 * the script reports text it found on a source-language page.
 */
class ScreenTextController extends Controller
{
    public function dictionary(Request $request, string $locale, Dictionary $dictionary): JsonResponse
    {
        abort_unless(Dictionary::enabled() && $locale !== Languages::source() && app(Languages::class)->find($locale), 404);

        $response = response()->json(['locale' => $locale, 'version' => $dictionary->version($locale), 'entries' => (object) $dictionary->for($locale)]);

        // The address carries the version, so a changed dictionary is a new address.
        return $request->query('v') === $dictionary->version($locale)
            ? $response->setPublic()->setMaxAge(86400)
            : $response->setPrivate()->setMaxAge(0);
    }

    public function discover(Request $request, Dictionary $dictionary): JsonResponse
    {
        $mode = (string) config('translation.auto.discover', 'scan');
        abort_unless(Dictionary::enabled() && ($mode === 'always' || ($mode === 'auth' && $request->user())), 404);

        $data = $request->validate([
            'texts' => ['required', 'array', 'max:50'],
            'texts.*' => ['string', 'max:' . (int) config('translation.auto.max_length', 500)],
        ]);

        foreach ($data['texts'] as $text) {
            $dictionary->noteSeen($text);
        }

        return response()->json(['new' => $dictionary->flushFound()]);
    }
}
