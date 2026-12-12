<?php

namespace Itqan\EventThemes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Itqan\EventThemes\Areas;
use Itqan\EventThemes\Contrast;
use Itqan\EventThemes\Http\DesignForm;
use Itqan\EventThemes\Models\ThemePreset;
use Itqan\EventThemes\PresetLoader;
use Itqan\EventThemes\ThemeResolver;

/** Admin: presets, the starting designs events are made from. */
class PresetController extends Controller
{
    public function __construct(
        private readonly Areas $areas,
        private readonly Contrast $contrast,
        private readonly ThemeResolver $resolver,
    ) {
    }

    public function index(PresetLoader $loader): View
    {
        // The first visit loads the project's ready-made presets.
        if (! ThemePreset::query()->exists()) {
            $loader->load();
        }

        return view('event-themes::admin.presets.index', [
            'presets' => ThemePreset::query()->withCount('events')->orderBy('name')->get(),
            'configured' => array_keys((array) config('event-themes.presets', [])),
        ]);
    }

    public function load(Request $request, PresetLoader $loader): RedirectResponse
    {
        $result = $loader->load($request->boolean('replace'));
        $this->resolver->forget();

        return back()->with('event_status', sprintf('Ready-made presets: %d added, %d reset.', $result['added'], $result['updated']));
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
}
