<?php

namespace Itqan\TranslationEngine\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\ScreenText\Dictionary;
use Itqan\TranslationEngine\ScreenText\HtmlTranslator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Translates the whole page (config translation.auto): every fixed piece of
 * text in the HTML is looked up in the screen-text dictionary of the request's
 * language and replaced on the server, so the page arrives translated (no
 * flash, works without JavaScript). Livewire updates are translated the same
 * way, and a small script handles text that JavaScript adds later.
 *
 * On a source-language page it can also note text it has not seen before
 * (config translation.auto.discover), to be translated in the background.
 */
class TranslatePage
{
    public function __construct(private readonly Dictionary $dictionary, private readonly Languages $languages)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! Dictionary::enabled() || $this->excluded($request) || $response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return $response;
        }

        try {
            $locale = $this->languages->current();
            $source = $locale === Languages::source();
            $discover = $source && $this->mayDiscover($request);

            if ($source && ! $discover && ! $this->injectsScript()) {
                return $response;
            }

            if ($this->isHtml($response)) {
                $html = $this->html((string) $response->getContent(), $locale, $source, $discover);
                $response->setContent($this->withScript($html, $locale, $request));
            } elseif ($response instanceof JsonResponse && $this->isLivewire($request)) {
                $data = $response->getData(true);
                array_walk_recursive($data, function (&$value, $key) use ($locale, $source, $discover): void {
                    if ($key === 'html' && is_string($value)) {
                        $value = $this->html($value, $locale, $source, $discover);
                    }
                });
                $response->setData($data);
            }

            if ($discover) {
                app()->terminating(fn () => $this->dictionary->flushFound());
            }
        } catch (Throwable $e) {
            // The untranslated page is always better than an error page.
            report($e);
        }

        return $response;
    }

    private function html(string $html, string $locale, bool $source, bool $discover): string
    {
        return HtmlTranslator::translate($html, function (string $text) use ($locale, $source, $discover): ?string {
            if ($source) {
                if ($discover) {
                    $this->dictionary->noteSeen($text);
                }

                return null;
            }

            $translated = $this->dictionary->translate($text, $locale);

            return $translated === null ? null : e($translated);
        });
    }

    /** The browser script, before </body>, for text that JavaScript adds after the page has loaded. */
    private function withScript(string $html, string $locale, Request $request): string
    {
        if (! $this->injectsScript() || ($locale === Languages::source() && ! $this->mayDiscover($request)) || stripos($html, '</body>') === false) {
            return $html;
        }

        $script = view('translation-engine::screen-text-script', [
            'locale' => $locale,
            'source' => $locale === Languages::source(),
            'dictionaryUrl' => $locale === Languages::source() ? null : route('translation-engine.screen-text.dictionary', ['locale' => $locale, 'v' => $this->dictionary->version($locale)]),
            'discoverUrl' => $locale === Languages::source() ? route('translation-engine.screen-text.discover') : null,
        ])->render();

        $at = strripos($html, '</body>');

        return substr($html, 0, $at) . $script . substr($html, $at);
    }

    private function injectsScript(): bool
    {
        return (bool) config('translation.auto.script', true);
    }

    /** "off", "scan" (only translation:scan adds text), "auth" (also pages seen by signed-in users) or "always". */
    private function mayDiscover(Request $request): bool
    {
        return match ((string) config('translation.auto.discover', 'scan')) {
            'always' => true,
            'auth' => $request->user() !== null,
            default => false,
        };
    }

    private function excluded(Request $request): bool
    {
        $prefix = trim((string) config('translation.admin.prefix', 'admin/translations'), '/');
        $except = array_merge([$prefix, $prefix . '/*', 'translation/*'], (array) config('translation.auto.except', []));

        if ($request->is(...$except)) {
            return true;
        }

        $only = (array) config('translation.auto.only', []);

        return $only !== [] && ! $request->is(...$only) && ! $this->isLivewire($request);
    }

    private function isHtml(Response $response): bool
    {
        $type = (string) $response->headers->get('Content-Type', 'text/html');

        $status = $response->getStatusCode();

        return str_contains($type, 'text/html') && ($status < 300 || $status >= 400);
    }

    private function isLivewire(Request $request): bool
    {
        return $request->hasHeader('X-Livewire') || $request->is('livewire/update', 'livewire/message/*', 'livewire-*/update');
    }
}
