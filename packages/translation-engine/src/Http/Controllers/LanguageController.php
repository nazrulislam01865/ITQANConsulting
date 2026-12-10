<?php

namespace Itqan\TranslationEngine\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Itqan\TranslationEngine\CostEstimator;
use Itqan\TranslationEngine\LanguageCatalogue;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\Support\Scripts;
use Itqan\TranslationEngine\TranslationManager;

/**
 * Admin > Translations > Languages: the project's languages as data. A
 * language is picked from the catalogue (every technical detail filled in)
 * or typed by hand, checked, estimated, translated in bulk, previewed and
 * then shown to visitors. No code change is needed for a new language.
 */
class LanguageController extends Controller
{
    /** Fields an admin may set on a language. */
    private const FIELDS = ['code', 'name', 'native_name', 'slug', 'script', 'html_lang', 'short_label', 'prompt_name', 'digits', 'font_family'];

    public function __construct(private readonly LanguageCatalogue $catalogue)
    {
    }

    public function index(CostEstimator $estimator): View
    {
        abort_unless(TranslationManager::ready(), 500, 'Please run the database migrations first (php artisan migrate).');

        $languages = Language::query()->ordered()->get();
        $used = $languages->pluck('code')->all();

        return view('translation-engine::admin.languages', [
            'languages' => $languages,
            'source' => Languages::source(),
            // Only for languages not translated yet: that is when the estimate is needed (and it reads every text).
            'estimates' => $languages->where('code', '!=', Languages::source())->where('auto_translate', false)->mapWithKeys(fn (Language $language) => [$language->code => $estimator->forLanguage($language)]),
            'catalogue' => collect($this->catalogue->all())->except($used)->map(fn (array $entry, string $tag) => $this->catalogue->attributes($tag))->sortBy('name'),
            'scripts' => Scripts::known(),
            'numbering' => Scripts::numberingSystems(),
            'enabled' => app(TranslationManager::class)->enabled(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // From the catalogue: its details, with anything the admin changed on the form.
        $input = $request->only(self::FIELDS);

        if (($tag = $request->input('catalogue')) && $this->catalogue->get((string) $tag)) {
            $input = array_merge($this->catalogue->attributes((string) $tag), array_filter($input, fn ($value) => $value !== null && $value !== ''));
        }

        $data = $this->catalogue->validate($input);

        $language = Language::query()->create($data + [
            'is_default' => false,
            'is_active' => true,
            // Nothing is translated or shown until the admin chooses to.
            'auto_translate' => false,
            'is_public' => false,
            'sort_order' => (int) Language::query()->max('sort_order') + 10,
        ]);

        Log::info('[Translation] Language added: ' . $language->code, ['user_id' => $request->user()?->getAuthIdentifier()]);

        return redirect()->route('translation-engine.languages.index')->with('status', $language->name . ' is added. Nothing is translated or shown yet: check the estimate below, then choose "Translate everything".');
    }

    public function edit(Language $language): View
    {
        return view('translation-engine::admin.language-edit', [
            'language' => $language,
            'scripts' => Scripts::known(),
            'numbering' => Scripts::numberingSystems(),
            'source' => Languages::source(),
        ]);
    }

    public function update(Request $request, Language $language): RedirectResponse
    {
        // The code cannot change: every translation is saved under it.
        $data = $this->catalogue->validate(['code' => $language->code] + $request->only(self::FIELDS), $language->id);
        unset($data['code']);

        $language->fill($data)->save();

        Log::info('[Translation] Language settings changed: ' . $language->code, ['user_id' => $request->user()?->getAuthIdentifier()]);

        return redirect()->route('translation-engine.languages.index')->with('status', $language->name . ' is saved.');
    }

    /**
     * Turns on automatic translation for a language and queues everything it
     * is missing. Saved memory is used first; the rest is sent in batches.
     */
    public function translateAll(Request $request, Language $language, TranslationManager $manager): RedirectResponse
    {
        abort_if($language->code === Languages::source() || ! $language->is_active, 404);

        if (! $manager->enabled()) {
            return back()->withErrors(['translate' => 'Translation is switched off (TRANSLATION_ENABLED=false in .env). Nothing was queued.']);
        }

        $language->forceFill(['auto_translate' => true])->save();
        $queued = 0;

        TranslationSource::query()->where('active', true)->chunkById(200, function ($sources) use ($manager, $language, &$queued): void {
            // The whole chunk is queued before any job runs, so each job finds companions to send in the same call.
            $created = [];
            foreach ($sources as $source) {
                array_push($created, ...$manager->queueMissing($source, [$language->code]));
            }
            $manager->dispatch($created);
            $queued += count($created);
        });

        Log::info('[Translation] Translate everything: ' . $language->code . ', ' . $queued . ' queued', ['user_id' => $request->user()?->getAuthIdentifier()]);

        return redirect()->route('translation-engine.languages.index')->with('status', $queued > 0
            ? $queued . ' texts are queued for ' . $language->name . '. They are translated in the background, several to a call; new English is translated from now on as well.'
            : 'Nothing is missing in ' . $language->name . '. New English is translated from now on.');
    }
}
