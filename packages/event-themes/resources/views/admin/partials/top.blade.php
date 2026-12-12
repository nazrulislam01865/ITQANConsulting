{{-- Shared top of every screen: the module's styles, its tabs and its messages. --}}
@include('event-themes::admin.partials.styles')

<nav class="et-tabs" aria-label="Event themes">
  @foreach([
    ['event-themes.events.index', 'Events', request()->routeIs('event-themes.events.*')],
    ['event-themes.presets.index', 'Presets', request()->routeIs('event-themes.presets.*')],
    ['event-themes.motion', 'Motion', request()->routeIs('event-themes.motion')],
    ['event-themes.settings', 'Settings', request()->routeIs('event-themes.settings')],
  ] as [$route, $label, $active])
    <a href="{{ route($route) }}" @class(['is-active' => $active]) @if($active) aria-current="page" @endif>{{ $label }}</a>
  @endforeach
</nav>

@if(session('event_status'))
  <div class="et-note et-note-ok" role="status">{{ session('event_status') }}</div>
@endif
@if(session('event_error'))
  <div class="et-note et-note-bad" role="alert">
    {{ session('event_error') }}
    @if(session('event_link'))
      <p style="margin: 10px 0 0"><a class="btn small" href="{{ session('event_link')['url'] }}">{{ session('event_link')['label'] }}</a></p>
    @endif
  </div>
@endif
@if($errors->any())
  <div class="et-note et-note-bad" role="alert">
    <strong>Please fix these and save again.</strong>
    <ul>
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif
