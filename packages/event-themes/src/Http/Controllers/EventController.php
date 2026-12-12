<?php

namespace Itqan\EventThemes\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Itqan\EventThemes\Areas;
use Itqan\EventThemes\Contrast;
use Itqan\EventThemes\Http\DesignForm;
use Itqan\EventThemes\Models\ThemeEvent;
use Itqan\EventThemes\Models\ThemePreset;
use Itqan\EventThemes\Models\ThemeSetting;
use Itqan\EventThemes\ThemeResolver;

/** Admin: the scheduled events (list, form, turn on or off, move the end, preview). */
class EventController extends Controller
{
    public const INPUT_FORMAT = 'Y-m-d\TH:i';

    public function __construct(
        private readonly Areas $areas,
        private readonly Contrast $contrast,
        private readonly ThemeResolver $resolver,
    ) {
    }

    public function index(): View
    {
        return view('event-themes::admin.events.index', [
            'events' => ThemeEvent::query()->with('preset')->orderByDesc('starts_at')->get(),
            'presetCount' => ThemePreset::query()->count(),
            'paused' => ThemeSetting::paused(),
            'live' => $this->resolver->live(),
            'now' => CarbonImmutable::now(),
            'waiting' => $this->waitingNote(),
        ]);
    }

    public function create(Request $request): View
    {
        $tz = ThemeEvent::timezone();
        $start = CarbonImmutable::now($tz)->addDay()->startOfDay();
        $preset = ThemePreset::query()->find($request->integer('preset'));

        $event = new ThemeEvent([
            'name' => $preset ? $preset->name . ' ' . $start->year : '',
            'preset_id' => $preset?->id,
            'starts_at' => $start,
            'ends_at' => $start->addDays(7),
            'is_enabled' => false,
            'message' => $preset?->message,
            'icon' => $preset?->icon,
            'bar_scroll' => false,
            'bar_speed' => 30,
            'bar_dismissible' => true,
        ]);

        return $this->form($event);
    }

    public function store(Request $request, DesignForm $design): RedirectResponse
    {
        return $this->save($request, new ThemeEvent(), $design);
    }

    public function edit(ThemeEvent $event): View
    {
        return $this->form($event->load('preset'));
    }

    public function update(Request $request, ThemeEvent $event, DesignForm $design): RedirectResponse
    {
        return $this->save($request, $event, $design);
    }

    public function destroy(ThemeEvent $event): RedirectResponse
    {
        $paths = $this->paths($event->values);
        $event->delete();

        foreach ($paths as $path) {
            DesignForm::deleteIfUnused($path);
        }

        $this->resolver->forget();

        return redirect()->route('event-themes.events.index')->with('event_status', "“{$event->name}” was deleted.");
    }

    /** Turn on or off. Turning off brings the normal design back on the next page load. */
    public function toggle(ThemeEvent $event): RedirectResponse
    {
        if (! $event->is_enabled) {
            if ($clash = $this->clash($event, $event->starts_at, $event->ends_at)) {
                // It switches on by itself once the other one is turned off (see below).
                $this->setWaiting(['event' => $event->getKey(), 'blocked_by' => $clash->getKey()]);

                return back()
                    ->with('event_error', "“{$event->name}” can’t switch on while “{$clash->name}” is on. Turn that one off, and “{$event->name}” will switch on by itself.")
                    ->with('event_link', ['url' => route('event-themes.events.index') . '#event-' . $clash->getKey(), 'label' => 'Go to “' . $clash->name . '”']);
            }

            if ($this->contrast->problems($event) && ! $event->contrast_confirmed_at) {
                return redirect()->route('event-themes.events.edit', $event)->with('event_error', 'Some text would be hard to read. Check the colours below and confirm before switching it on.');
            }
        }

        $event->is_enabled = ! $event->is_enabled;
        $event->save();

        $next = null;

        if (! $event->is_enabled) {
            $next = $this->switchOnWaiting($event);
        }

        $this->resolver->forget();

        $message = $event->is_enabled ? "“{$event->name}” is switched on." : "“{$event->name}” is switched off. The normal design shows again.";

        if ($next) {
            $message .= " “{$next->name}” was waiting for it, so it is now switched on.";
        }

        return back()->with('event_status', $message);
    }

    /** Moves the end by a day (moon sighting can move Eid by a day). */
    public function moveEnd(Request $request, ThemeEvent $event): RedirectResponse
    {
        $days = $request->integer('days');
        abort_unless(in_array($days, [-1, 1], true), 422);

        $end = $event->ends_at->addDays($days);

        if ($end->lte($event->starts_at)) {
            return back()->with('event_error', 'The end must stay after the start.');
        }

        if ($event->is_enabled && ($clash = $this->clash($event, $event->starts_at, $end))) {
            return back()->with('event_error', "The new end overlaps with “{$clash->name}”.");
        }

        $event->ends_at = $end;
        $event->save();
        $this->resolver->forget();

        return back()->with('event_status', "“{$event->name}” now ends " . $event->localEnd()->format('j M Y, g:i A') . '.');
    }

    /** Shows the event on the real site, for this admin only, until "Leave preview" or the time limit. */
    public function preview(ThemeEvent $event): View
    {
        $this->resolver->startPreview($event);

        return view('event-themes::admin.events.preview', [
            'event' => $event,
            'url' => url((string) config('event-themes.preview.path', '/')),
        ]);
    }

    public function stopPreview(Request $request): RedirectResponse
    {
        $this->resolver->stopPreview();
        $back = url()->previous();

        // Back to the page the admin was on, unless that was the preview screen itself.
        return str_contains($back, '/preview') || $back === $request->fullUrl()
            ? redirect()->route('event-themes.events.index')->with('event_status', 'Preview closed.')
            : redirect()->to($back);
    }

    private function form(ThemeEvent $event): View
    {
        return view('event-themes::admin.events.form', [
            'event' => $event,
            'presets' => ThemePreset::query()->orderBy('name')->get(),
            'groups' => $this->areas->groups(),
            'icons' => (array) config('event-themes.bar.icons', []),
            'effects' => app(\Itqan\EventThemes\Motion::class)->festiveOptions(),
            'timezone' => ThemeEvent::timezone(),
            'problems' => $event->exists ? $this->contrast->problems($event) : [],
        ]);
    }

    private function save(Request $request, ThemeEvent $event, DesignForm $design): RedirectResponse
    {
        $icons = array_keys((array) config('event-themes.bar.icons', []));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'preset_id' => ['nullable', 'integer', 'exists:event_theme_presets,id'],
            'starts_at' => ['required', 'date_format:' . self::INPUT_FORMAT],
            'ends_at' => ['required', 'date_format:' . self::INPUT_FORMAT],
            'is_enabled' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:300'],
            'link_url' => ['nullable', 'string', 'max:500', 'regex:~^(https?://[^\s]+|/[^\s]*|#[^\s]*)$~i'],
            'link_label' => ['nullable', 'required_with:link_url', 'string', 'max:80'],
            'icon' => ['nullable', 'in:' . implode(',', $icons)],
            'bar_scroll' => ['nullable', 'boolean'],
            'bar_speed' => ['nullable', 'integer', 'between:8,120'],
            'bar_dismissible' => ['nullable', 'boolean'],
            'confirm_contrast' => ['nullable', 'boolean'],
        ] + $design->rules(), [
            'link_url.regex' => 'The link must start with https://, / (a page of this site) or #.',
        ], [
            'starts_at' => 'start',
            'ends_at' => 'end',
            'link_url' => 'link',
            'link_label' => 'link text',
        ] + $design->attributes());

        $tz = ThemeEvent::timezone();
        $start = CarbonImmutable::createFromFormat(self::INPUT_FORMAT, $data['starts_at'], $tz);
        $end = CarbonImmutable::createFromFormat(self::INPUT_FORMAT, $data['ends_at'], $tz);
        $enabled = $request->boolean('is_enabled');

        if ($end->lte($start)) {
            throw ValidationException::withMessages(['ends_at' => 'The end must be after the start.']);
        }

        if ($enabled && ($clash = $this->clash($event, $start, $end))) {
            throw ValidationException::withMessages(['starts_at' => sprintf(
                'These dates overlap with “%s” (%s to %s). Only one event can show at a time: change the dates, or switch the other one off.',
                $clash->name,
                $clash->localStart()->format('j M Y, g:i A'),
                $clash->localEnd()->format('j M Y, g:i A'),
            )]);
        }

        $before = (array) $event->values;

        $event->fill([
            'name' => $data['name'],
            'slug' => $this->slug($data['name']),
            'preset_id' => $data['preset_id'] ?? null,
            'starts_at' => $start,
            'ends_at' => $end,
            'is_enabled' => $enabled,
            'message' => $data['message'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'link_label' => $data['link_label'] ?? null,
            'icon' => $data['icon'] ?? null,
            'bar_scroll' => $request->boolean('bar_scroll'),
            'bar_speed' => (int) ($data['bar_speed'] ?? 30),
            'bar_dismissible' => $request->boolean('bar_dismissible'),
        ]);
        $event->setRelation('preset', ThemePreset::query()->find($event->preset_id));

        // Readability is checked on the colours alone, before any upload is stored.
        $event->values = array_replace($before, ['colors' => $design->values($this->colorsOnly($request), null)['colors'] ?? []]);
        $problems = $this->contrast->problems($event);

        if ($problems && $enabled && ! $request->boolean('confirm_contrast')) {
            session()->flash('event_theme_problems', $problems);

            throw ValidationException::withMessages(['confirm_contrast' => 'Some text would be hard to read (see the list above the Save button). Change the colours, or tick the box to confirm you checked them in the preview.']);
        }

        $event->contrast_confirmed_at = $problems ? ($request->boolean('confirm_contrast') ? now() : $event->contrast_confirmed_at) : null;
        $event->values = $design->values($request, $before);
        $event->save();
        $design->cleanUp();
        $this->resolver->forget();

        $status = match ($event->status()) {
            'live' => 'Saved. It is showing on the website now.',
            'scheduled' => 'Saved. It starts ' . $event->localStart()->format('j M Y, g:i A') . ' (' . $event->localStart()->diffForHumans() . ').',
            'ended' => 'Saved. Its end time has passed, so it does not show.',
            default => 'Saved. It is switched off, so it does not show.',
        };

        return redirect()->route('event-themes.events.edit', $event)->with('event_status', $status);
    }

    /** The request with only its colour fields (for the readability check). */
    private function colorsOnly(Request $request): Request
    {
        return new Request(['colors' => (array) $request->input('colors', [])]);
    }

    /** The event waiting to switch on, and the one it waits for: ['event' => id, 'blocked_by' => id], or null. */
    private function waiting(): ?array
    {
        $waiting = json_decode((string) ThemeSetting::value('waiting', ''), true);

        return is_array($waiting) && isset($waiting['event'], $waiting['blocked_by']) ? $waiting : null;
    }

    private function setWaiting(?array $waiting): void
    {
        ThemeSetting::put('waiting', $waiting ? json_encode($waiting) : '');
    }

    /** For the events list: "X will switch on when Y is turned off", or null. */
    private function waitingNote(): ?array
    {
        $waiting = $this->waiting();
        $event = $waiting ? ThemeEvent::query()->find($waiting['event']) : null;
        $blocker = $waiting ? ThemeEvent::query()->find($waiting['blocked_by']) : null;

        if (! $event || ! $blocker || $event->is_enabled || ! $blocker->is_enabled) {
            return null;
        }

        return ['event' => $event->name, 'blocked_by' => $blocker->name];
    }

    /**
     * Called when an event is turned off: an event that was waiting for it
     * switches on now, if nothing else is in its way.
     */
    private function switchOnWaiting(ThemeEvent $stopped): ?ThemeEvent
    {
        $waiting = $this->waiting();

        if ($waiting && (int) $waiting['event'] === $stopped->getKey()) {
            $this->setWaiting(null);
        }

        if (! $waiting || (int) $waiting['blocked_by'] !== $stopped->getKey()) {
            return null;
        }

        $this->setWaiting(null);
        $next = ThemeEvent::query()->find($waiting['event']);

        if (! $next || $next->is_enabled) {
            return null;
        }

        if ($clash = $this->clash($next, $next->starts_at, $next->ends_at)) {
            $this->setWaiting(['event' => $next->getKey(), 'blocked_by' => $clash->getKey()]);

            return null;
        }

        if ($this->contrast->problems($next) && ! $next->contrast_confirmed_at) {
            return null;
        }

        $next->is_enabled = true;
        $next->save();

        return $next;
    }

    private function clash(ThemeEvent $event, CarbonImmutable $start, CarbonImmutable $end): ?ThemeEvent
    {
        return ThemeEvent::query()
            ->overlapping($start, $end)
            ->when($event->exists, fn ($q) => $q->whereKeyNot($event->getKey()))
            ->orderBy('starts_at')
            ->first();
    }

    private function slug(string $name): string
    {
        return Str::limit(Str::slug($name), 140, '') ?: 'event';
    }

    /** @return list<string> */
    private function paths(?array $values): array
    {
        $paths = [];

        foreach ((array) ($values['images'] ?? []) as $slots) {
            foreach ((array) $slots as $path) {
                if (is_string($path) && $path !== '') {
                    $paths[] = $path;
                }
            }
        }

        return $paths;
    }
}
