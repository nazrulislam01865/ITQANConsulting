@extends(config('event-themes.admin.layout'))

@section('title', $preset->exists ? 'Edit preset' : 'New preset')
@section('inline_errors', '1')

@section('content')
<div class="page-head">
  <div>
    <h2>{{ $preset->exists ? $preset->name . ' preset' : 'New preset' }}.</h2>
    <p>A preset is a starting design. Empty boxes keep the website’s normal design.</p>
  </div>
  <a class="btn" href="{{ route('event-themes.presets.index') }}">← Back to presets</a>
</div>

@include('event-themes::admin.partials.top')

<form method="POST" enctype="multipart/form-data" data-et-form
      action="{{ $preset->exists ? route('event-themes.presets.update', $preset) : route('event-themes.presets.store') }}">
  @csrf
  @if($preset->exists) @method('PUT') @endif

  <section class="et-step">
    <h3><b>1</b> About this preset</h3>
    <div class="form-grid">
      <div class="field">
        <label for="p-name">Name</label>
        <input id="p-name" name="name" value="{{ old('name', $preset->name) }}" maxlength="120" required placeholder="Ramadan">
      </div>
      <div class="field">
        <label for="p-key">Short name</label>
        <input id="p-key" name="key" value="{{ old('key', $preset->key) }}" maxlength="60" required pattern="[a-z0-9][a-z0-9_\-]*" placeholder="ramadan">
      </div>
      <div class="field full">
        <label for="p-description">Description <span class="et-muted">(optional)</span></label>
        <input id="p-description" name="description" value="{{ old('description', $preset->description) }}" maxlength="500">
      </div>
      <div class="field">
        <label for="p-message">Greeting for new events <span class="et-muted">(optional)</span></label>
        <input id="p-message" name="message" value="{{ old('message', $preset->message) }}" maxlength="300" placeholder="Ramadan Mubarak">
      </div>
      <div class="field">
        <label for="p-icon">Greeting icon</label>
        <select id="p-icon" name="icon">
          <option value="">No icon</option>
          @foreach($icons as $value => $label)
            <option value="{{ $value }}" @selected(old('icon', $preset->icon) === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="p-ambient">Falling effect</label>
        <select id="p-ambient" name="ambient">
          <option value="">No effect</option>
          @foreach($effects as $value => $label)
            <option value="{{ $value }}" @selected(old('ambient', $preset->values['ambient'] ?? '') === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <span class="et-muted et-small">Snow, stars, petals or sparkles drawn over the page during the event. Switched on or off in Motion.</span>
      </div>
    </div>
  </section>

  @php($step = 1)
  @foreach($groups as $group => $areas)
    @php($step++)
    <section class="et-step">
      <h3><b>{{ $step }}</b> {{ $group }}</h3>
      @foreach($areas as $area)
        @include('event-themes::admin.partials.area', ['area' => $area, 'source' => $preset, 'isEvent' => false])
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
    </div>
  @endif

  <div class="et-sticky">
    <button class="btn primary" type="submit">Save preset</button>
  </div>
</form>

@if($preset->exists && ! $preset->events()->exists())
  <section class="et-step">
    <h3>Delete this preset</h3>
    <p class="et-muted">Only a preset that no event uses can be deleted. Its images are removed too.</p>
    <form method="POST" action="{{ route('event-themes.presets.destroy', $preset) }}" onsubmit="return confirm('Delete the {{ e(addslashes($preset->name)) }} preset? This cannot be undone.')">
      @csrf
      @method('DELETE')
      <button class="btn danger" type="submit">Delete preset</button>
    </form>
  </section>
@endif

@include('event-themes::admin.partials.form-script')
@endsection
