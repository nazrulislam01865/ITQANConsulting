<?php

namespace Itqan\EventThemes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Itqan\EventThemes\Areas;
use Itqan\EventThemes\Contrast;
use Itqan\EventThemes\Http\DesignForm;
use Itqan\EventThemes\Models\ThemePreset;
use Itqan\EventThemes\Motion;
use Itqan\EventThemes\PresetLoader;
use Itqan\EventThemes\ThemeResolver;

/** Admin: presets, the starting designs events are made from. */
class PresetController extends Controller
{
    public function __construct(
        private readonly Areas $areas,
        private readonly Contrast $contrast,
        private readonly ThemeResolver $resolver,
        private readonly Motion $motion,
    ) {
    }

    public function index(PresetLoader $loader): View
    {
        // The first visit loads the project's ready-made presets.
        if (! ThemePreset::query()->exists()) {
            $loader->load();
        }

        $presets = ThemePreset::query()->withCount('events')->orderBy('name')->get();

        return view('event-themes::admin.presets.index', [
            'presets' => $presets,
            // Ready-made presets the project lists in its config but that are not in the database yet.
            'missing' => array_values(array_diff(array_keys((array) config('event-themes.presets', [])), $presets->pluck('key')->all())),
            'effects' => $this->motion->festiveOptions(),
        ]);
    }

    public function load(PresetLoader $loader): RedirectResponse
    {
        $result = $loader->load();
        $this->resolver->forget();

        return back()->with('event_status', sprintf('%d ready-made %s added.', $result['added'], Str::plural('preset', $result['added'])));
    }

    public function create(): View
    {
        return $this->form(new ThemePreset());
    }

    public function store(Request $request, DesignForm $design): RedirectResponse
    {
        return $this->save($request, new ThemePreset(), $design);
    }

    public function edit(ThemePreset $preset): View
    {
        return $this->form($preset);
    }

    public function update(Request $request, ThemePreset $preset, DesignForm $design): RedirectResponse
    {
        return $this->save($request, $preset, $design);
    }

    /** A copy to start a new design from. It shares the same images, which are only removed when no design uses them. */
    public function copy(ThemePreset $preset): RedirectResponse
    {
        $copy = $preset->replicate();
        $copy->name = Str::limit($preset->name . ' (copy)', 120, '');
        $copy->key = $this->freeKey($preset->key . '-copy');
        $copy->save();

        return redirect()->route('event-themes.presets.edit', $copy)->with('event_status', 'Copied. Change the name and colours, then save.');
    }

    public function destroy(ThemePreset $preset): RedirectResponse
    {
        if ($preset->events()->exists()) {
            return back()->with('event_error', "“{$preset->name}” is used by an event. Change that event's preset first.");
        }

        $images = (array) ($preset->values['images'] ?? []);
        $preset->delete();

        foreach ($images as $slots) {
            foreach ((array) $slots as $path) {
                is_string($path) && $path !== '' && DesignForm::deleteIfUnused($path);
            }
        }

        return redirect()->route('event-themes.presets.index')->with('event_status', "“{$preset->name}” was deleted.");
    }

    private function form(ThemePreset $preset): View
    {
        return view('event-themes::admin.presets.form', [
            'preset' => $preset,
            'groups' => $this->areas->groups(),
            'icons' => (array) config('event-themes.bar.icons', []),
            'effects' => $this->motion->festiveOptions(),
            'problems' => $preset->exists ? $this->contrast->problems($preset) : [],
        ]);
    }

    private function save(Request $request, ThemePreset $preset, DesignForm $design): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9_-]*$/', Rule::unique('event_theme_presets', 'key')->ignore($preset->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'message' => ['nullable', 'string', 'max:300'],
            'icon' => ['nullable', 'in:' . implode(',', array_keys((array) config('event-themes.bar.icons', [])))],
        ] + $design->rules(), [
            'key.regex' => 'The short name uses small letters, numbers, - and _ only.',
        ], ['key' => 'short name'] + $design->attributes());

        $before = (array) $preset->values;
        $preset->fill($data);
        $preset->values = $design->values($request, $before);
        $preset->save();
        $design->cleanUp();
        $this->resolver->forget();

        $note = $this->contrast->problems($preset) ? ' Some text may be hard to read: see the list below.' : '';

        return redirect()->route('event-themes.presets.edit', $preset)->with('event_status', 'Preset saved. Events made from it change too, where they have not set their own value.' . $note);
    }

    /** "ramadan-copy", or "ramadan-copy-2" and so on when that short name is taken. */
    private function freeKey(string $base): string
    {
        $base = Str::limit($base, 50, '');
        $key = $base;
        $n = 2;

        while (ThemePreset::query()->where('key', $key)->exists()) {
            $key = $base . '-' . $n++;
        }

        return $key;
    }
}
