@extends(config('event-themes.admin.layout'))

@section('title', 'Event theme presets')
@section('inline_errors', '1')

@section('content')
<div class="page-head">
  <div>
    <h2>Presets.</h2>
    <p>A preset is a ready design for an event. Change it and every event made from it follows, except the parts that event sets itself.</p>
  </div>
  <a class="btn primary" href="{{ route('event-themes.presets.create') }}">New preset</a>
</div>

@include('event-themes::admin.partials.top')

@if($missing !== [])
  <div class="et-note" role="status" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between">
    <span>Ready-made presets not added yet: {{ implode(', ', $missing) }}.</span>
    <form method="POST" action="{{ route('event-themes.presets.load') }}" style="margin: 0">
      @csrf
      <button class="btn small" type="submit">Add them</button>
    </form>
  </div>
@endif

@if($presets->isEmpty())
  <div class="et-empty"><p>No presets yet. Create one, or copy one you have.</p></div>
@else
  <ul class="et-list" role="list">
    @foreach($presets as $preset)
      @php($swatches = collect($preset->values['colors'] ?? [])->flatten()->filter()->unique()->take(8))
      <li class="et-row">
        <div>
          <h3>{{ $preset->name }}</h3>
          @if($preset->description)<p class="et-muted et-small">{{ $preset->description }}</p>@endif
          @if($swatches->isNotEmpty())
            <div class="et-swatches" aria-hidden="true">@foreach($swatches as $swatch)<span style="background: {{ $swatch }}"></span>@endforeach</div>
          @endif
        </div>
        <p class="et-muted et-small">
          {{ $preset->events_count }} {{ \Illuminate\Support\Str::plural('event', $preset->events_count) }}
          @if(isset($effects[$preset->values['ambient'] ?? '']))
            · {{ $effects[$preset->values['ambient']] }} effect
          @endif
        </p>
        <div class="button-row">
          <a class="btn small primary" href="{{ route('event-themes.events.create', ['preset' => $preset->id]) }}">Make an event</a>
          <a class="btn small" href="{{ route('event-themes.presets.edit', $preset) }}">Edit</a>
          <form method="POST" action="{{ route('event-themes.presets.copy', $preset) }}" style="margin: 0">
            @csrf
            <button class="btn small" type="submit">Copy</button>
          </form>
        </div>
      </li>
    @endforeach
  </ul>
@endif
@endsection
