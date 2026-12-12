@extends(config('event-themes.admin.layout'))

@section('title', 'Event themes')
@section('inline_errors', '1')

@section('content')
<div class="page-head">
  <div>
    <h2>Event themes.</h2>
    <p>Seasonal designs for the website. Each event starts from a preset, changes what it needs, and shows by itself from its start time to its end time ({{ \Itqan\EventThemes\Models\ThemeEvent::timezone() }} time). Outside every event the normal design shows.</p>
  </div>
  <a class="btn primary" href="{{ route('event-themes.events.create') }}">New event</a>
</div>

@include('event-themes::admin.partials.top')

@if(! config('event-themes.enabled', true))
  <div class="et-note et-note-warn">Event themes are switched off on this server (EVENT_THEMES=false), so no event shows.</div>
@elseif($paused)
  <div class="et-note et-note-warn">All event themes are paused in <a href="{{ route('event-themes.settings') }}">Settings</a>, so no event shows.</div>
@elseif($live)
  <div class="et-note et-note-ok">Showing now: <strong>{{ $live->name }}</strong>, until {{ $live->localEnd()->format('j M Y, g:i A') }}.</div>
@else
  <div class="et-note et-note-ok">Showing now: the normal design.</div>
@endif

@if($waiting)
  <div class="et-note et-note-warn" role="status">“{{ $waiting['event'] }}” will switch on by itself when “{{ $waiting['blocked_by'] }}” is turned off.</div>
@endif

@if($events->isEmpty())
  <div class="et-empty">
    <p>No events yet.</p>
    <p class="et-muted et-small">{{ $presetCount ? 'Start one from a preset.' : 'Presets are loaded the first time you open the Presets tab.' }}</p>
    <p style="margin-top: 12px"><a class="btn primary" href="{{ route('event-themes.events.create') }}">New event</a></p>
  </div>
@else
  <ul class="et-list" role="list">
    @foreach($events as $event)
      @php
        $status = $event->status($now);
        $label = ['live' => 'Live now', 'scheduled' => 'Scheduled', 'ended' => 'Ended', 'off' => 'Off'][$status];
        // A few of the event's colours (its own first, then its preset's), as a reminder of the look.
        $swatches = collect([$event->values['colors'] ?? [], $event->preset?->values['colors'] ?? []])
          ->flatMap(fn ($areas) => collect($areas)->flatten())->filter()->unique()->take(6)->values()->all();
      @endphp
      <li class="et-row" id="event-{{ $event->id }}">
        <div>
          <h3><span class="et-state et-state-{{ $status }}">{{ $label }}</span>{{ $event->name }}</h3>
          <p class="et-muted et-small">
            {{ $event->preset ? 'From the ' . $event->preset->name . ' preset' : 'No preset' }}
            @if($event->message) · “{{ \Illuminate\Support\Str::limit($event->message, 60) }}” @endif
          </p>
          @if($swatches)
            <div class="et-swatches" aria-hidden="true">
              @foreach($swatches as $swatch)<span style="background: {{ $swatch }}"></span>@endforeach
            </div>
          @endif
        </div>
        <div class="et-small">
          <p>{{ $event->localStart()->format('j M Y, g:i A') }}</p>
          <p>to {{ $event->localEnd()->format('j M Y, g:i A') }}</p>
          <p class="et-muted">
            @if($status === 'live') Ends {{ $event->ends_at->diffForHumans($now) }}
            @elseif($status === 'scheduled') Starts {{ $event->starts_at->diffForHumans($now) }}
            @elseif($status === 'ended') Ended {{ $event->ends_at->diffForHumans($now) }}
            @else Switched off
            @endif
          </p>
          @if(in_array($status, ['live', 'scheduled', 'off'], true))
            <div class="button-row" style="margin-top: 6px" aria-label="Move the end by a day">
              @foreach([-1 => 'End a day earlier', 1 => 'End a day later'] as $days => $title)
                <form method="POST" action="{{ route('event-themes.events.end', $event) }}">
                  @csrf
                  <input type="hidden" name="days" value="{{ $days }}">
                  <button class="btn small" type="submit" title="{{ $title }}">{{ $days > 0 ? 'End +1 day' : 'End −1 day' }}</button>
                </form>
              @endforeach
            </div>
          @endif
        </div>
        <div class="button-row">
          <a class="btn small" href="{{ route('event-themes.events.edit', $event) }}">Edit</a>
          <a class="btn small" href="{{ route('event-themes.events.preview', $event) }}">Preview</a>
          <form method="POST" action="{{ route('event-themes.events.toggle', $event) }}">
            @csrf
            <button class="btn small {{ $event->is_enabled ? 'danger' : '' }}" type="submit">{{ $event->is_enabled ? 'Turn off' : 'Turn on' }}</button>
          </form>
          <form method="POST" action="{{ route('event-themes.events.destroy', $event) }}" onsubmit="return confirm('Delete “{{ e(addslashes($event->name)) }}”? Its images are deleted too, unless another event or preset uses them.')">
            @csrf
            @method('DELETE')
            <button class="btn small danger" type="submit">Delete</button>
          </form>
        </div>
      </li>
    @endforeach
  </ul>
@endif
@endsection
