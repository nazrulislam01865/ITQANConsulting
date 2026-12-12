@extends(config('event-themes.admin.layout'))

@section('title', 'Event theme presets')
@section('inline_errors', '1')

@section('content')
<div class="page-head">
  <div>
    <h2>Presets.</h2>
    <p>Starting designs for events. Changing a preset changes every event made from it, except where an event set its own value.</p>
  </div>
  <a class="btn primary" href="{{ route('event-themes.presets.create') }}">New preset</a>
</div>

@include('event-themes::admin.partials.top')

@if($presets->isEmpty())
  <div class="et-empty"><p>No presets yet.</p></div>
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
        <p class="et-muted et-small">{{ $preset->events_count }} {{ \Illuminate\Support\Str::plural('event', $preset->events_count) }} · {{ count($preset->values['colors'] ?? [], COUNT_RECURSIVE) - count($preset->values['colors'] ?? []) }} colours</p>
        <div class="button-row">
          <a class="btn small" href="{{ route('event-themes.events.create', ['preset' => $preset->id]) }}">New event from it</a>
          <a class="btn small" href="{{ route('event-themes.presets.edit', $preset) }}">Edit</a>
          @if(! $preset->events_count)
            <form method="POST" action="{{ route('event-themes.presets.destroy', $preset) }}" onsubmit="return confirm('Delete the {{ e(addslashes($preset->name)) }} preset?')" style="margin: 0">
              @csrf
              @method('DELETE')
              <button class="btn small danger" type="submit">Delete</button>
            </form>
          @endif
        </div>
      </li>
    @endforeach
  </ul>
@endif

@if($configured)
  <div class="card" style="margin-top: 18px">
    <h3>Ready-made presets</h3>
    <p class="et-muted">This website’s config file has {{ count($configured) }}: {{ implode(', ', $configured) }}. Missing ones can be added again; “Reset” puts their colours back as written there (images are kept).</p>
    <div class="button-row" style="margin-top: 12px">
      <form method="POST" action="{{ route('event-themes.presets.load') }}" style="margin: 0">
        @csrf
        <button class="btn small" type="submit">Add missing presets</button>
      </form>
      <form method="POST" action="{{ route('event-themes.presets.load') }}" style="margin: 0" onsubmit="return confirm('Reset the ready-made presets to the colours in the config file? Changes made here to their colours are lost.')">
        @csrf
        <input type="hidden" name="replace" value="1">
        <button class="btn small danger" type="submit">Reset ready-made presets</button>
      </form>
    </div>
  </div>
@endif
@endsection
