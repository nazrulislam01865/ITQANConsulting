@extends(config('event-themes.admin.layout'))

@section('title', $event->exists ? 'Edit event theme' : 'New event theme')
@section('inline_errors', '1')

@section('content')
@php
  $format = \Itqan\EventThemes\Http\Controllers\EventController::INPUT_FORMAT;
  $barArea = app(\Itqan\EventThemes\Areas::class)->find('bar');
  $problems = session('event_theme_problems', $problems);
  $presetColors = $presets->mapWithKeys(fn ($p) => [$p->id => $p->values['colors'] ?? new stdClass()]);
  $step = 2;
@endphp
<div class="page-head">
  <div>
    <h2>{{ $event->exists ? $event->name : 'New event theme' }}.</h2>
    <p>Start from a preset and change only what you need. An empty box uses the preset’s colour or image, and without one the website’s normal design.</p>
  </div>
  <a class="btn" href="{{ route('event-themes.events.index') }}">← Back to events</a>
</div>

@include('event-themes::admin.partials.top')

<form method="POST" enctype="multipart/form-data" data-et-form data-presets="{{ json_encode($presetColors) }}"
      action="{{ $event->exists ? route('event-themes.events.update', $event) : route('event-themes.events.store') }}">
  @csrf
  @if($event->exists) @method('PUT') @endif

  <section class="et-step">
    <h3><b>1</b> Event and schedule</h3>
    <p>Times are {{ $timezone }} time. The theme shows by itself at the start and the normal design comes back at the end. Ramadan and Eid dates depend on the moon: change the end here, or with “End +1 day” in the list.</p>
    <div class="form-grid">
      <div class="field">
        <label for="et-name">Name</label>
        <input id="et-name" name="name" value="{{ old('name', $event->name) }}" maxlength="120" required placeholder="Ramadan 2027">
      </div>
      <div class="field">
        <label for="et-preset">Preset</label>
        <select id="et-preset" name="preset_id">
          <option value="">No preset (start from the normal design)</option>
          @foreach($presets as $preset)
            <option value="{{ $preset->id }}" @selected((string) old('preset_id', $event->preset_id) === (string) $preset->id)>{{ $preset->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="et-ambient">Falling effect</label>
        <select id="et-ambient" name="ambient">
          <option value="">Same as the preset</option>
          <option value="none" @selected(old('ambient', $event->values['ambient'] ?? '') === 'none')>No effect</option>
          @foreach($effects as $value => $label)
            <option value="{{ $value }}" @selected(old('ambient', $event->values['ambient'] ?? '') === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <span class="et-muted et-small">Snow, stars, petals or sparkles over the page while the event shows. Switched on or off in Motion.</span>
      </div>
      <div class="field">
        <label for="et-start">Starts</label>
        <input id="et-start" type="datetime-local" name="starts_at" value="{{ old('starts_at', $event->starts_at?->setTimezone($timezone)->format($format)) }}" required>
      </div>
      <div class="field">
        <label for="et-end">Ends</label>
        <input id="et-end" type="datetime-local" name="ends_at" value="{{ old('ends_at', $event->ends_at?->setTimezone($timezone)->format($format)) }}" required>
      </div>
      <label class="check-row"><input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $event->is_enabled))> Switched on (shows at the times above)</label>
    </div>
  </section>

  <section class="et-step">
    <h3><b>2</b> Greeting bar</h3>
    <p>A slim line at the very top of every page. Leave the message empty for no bar. It is translated with the website’s other text.</p>
    <div class="form-grid">
      <div class="field full">
        <label for="et-message">Message</label>
        <input id="et-message" name="message" value="{{ old('message', $event->message) }}" maxlength="300" placeholder="Ramadan Mubarak">
      </div>
      <div class="field">
        <label for="et-link">Link <span class="et-muted">(optional)</span></label>
        <input id="et-link" name="link_url" value="{{ old('link_url', $event->link_url) }}" maxlength="500" placeholder="/#contact or https://…">
      </div>
      <div class="field">
        <label for="et-link-label">Link text</label>
        <input id="et-link-label" name="link_label" value="{{ old('link_label', $event->link_label) }}" maxlength="80" placeholder="Book a call">
      </div>
      <div class="field">
        <label for="et-icon">Icon</label>
        <select id="et-icon" name="icon">
          <option value="">No icon</option>
          @foreach($icons as $value => $label)
            <option value="{{ $value }}" @selected(old('icon', $event->icon) === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="et-speed">Scroll speed (seconds for one pass)</label>
        <input id="et-speed" type="number" name="bar_speed" min="8" max="120" value="{{ old('bar_speed', $event->bar_speed ?? 30) }}">
      </div>
      <label class="check-row"><input type="checkbox" name="bar_scroll" value="1" @checked(old('bar_scroll', $event->bar_scroll))> Scroll the text (it stands still for visitors who ask their device for less motion)</label>
      <label class="check-row"><input type="checkbox" name="bar_dismissible" value="1" @checked(old('bar_dismissible', $event->bar_dismissible ?? true))> Visitors can close it (remembered for this event)</label>
    </div>
    @if($barArea)
      @include('event-themes::admin.partials.area', ['area' => $barArea, 'source' => $event, 'isEvent' => true, 'open' => true])
    @endif
  </section>

  @foreach($groups as $group => $areas)
    @php($areas = array_filter($areas, fn ($area) => $area['key'] !== 'bar'))
    @continue(! $areas)
    @php($step++)
    <section class="et-step">
      <h3><b>{{ $step }}</b> {{ $group }}</h3>
      <p>Open a part to change it. Parts you leave alone keep the preset’s look, or the normal design.</p>
      @foreach($areas as $area)
        @include('event-themes::admin.partials.area', ['area' => $area, 'source' => $event, 'isEvent' => true])
      @endforeach
    </section>
  @endforeach

  @if($problems)
    <div class="et-note et-note-warn et-problems" role="status">
      <strong>Hard to read: text below the {{ config('event-themes.contrast_minimum', 4.5) }} : 1 contrast that readers need.</strong>
      <ul>
        @foreach($problems as $problem)
          <li><span class="et-chip" style="background: {{ $problem['text'] }}"></span> on <span class="et-chip" style="background: {{ $problem['background'] }}"></span> {{ $problem['label'] }}: {{ $problem['ratio'] }} : 1</li>
        @endforeach
      </ul>
      <label class="check-row" style="margin-bottom: 0"><input type="checkbox" name="confirm_contrast" value="1" @checked(old('confirm_contrast'))> I checked these in the preview, on hover and with the keyboard, and they are readable.</label>
    </div>
  @endif

  <div class="et-sticky">
    <div class="button-row">
      <button class="btn primary" type="submit">Save event</button>
      @if($event->exists)
        <a class="btn" href="{{ route('event-themes.events.preview', $event) }}">Preview</a>
      @endif
    </div>
    <span class="et-muted et-small">Before switching it on: preview it on desktop and mobile, check text on hover and keyboard focus, and check the bar stands still with reduced motion.</span>
  </div>
</form>

@include('event-themes::admin.partials.form-script')
@endsection
