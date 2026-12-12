{{-- Greeting bar of the event shown (EventTheme::bar(), @eventThemeBar). Colours come from the theme stylesheet. --}}
@if($showBar)
  @php
    $link = trim((string) $event->link_url);
    $linkLabel = trim((string) $event->link_label);
  @endphp
  <aside class="event-bar{{ $event->bar_scroll ? ' is-scrolling' : '' }}" aria-label="{{ $event->name }}" data-event-bar-box style="--event-bar-speed: {{ max(8, min(120, (int) $event->bar_speed)) }}s">
    <div class="event-bar-window">
      <div class="event-bar-track">
        {{-- The second copy only shows while the text scrolls; screen readers and the keyboard skip it. --}}
        @foreach([false, true] as $copy)
          <p class="event-bar-item{{ $copy ? ' event-bar-copy' : '' }}" @if($copy) aria-hidden="true" @endif>
            @if($event->icon && isset($icons[$event->icon]))
              <span class="event-bar-icon">@include('event-themes::components.icon', ['name' => $event->icon])</span>
            @endif
            <span>{{ $event->message }}</span>
            @if($link !== '' && $linkLabel !== '')
              <a href="{{ $link }}" @if($copy) tabindex="-1" @endif>{{ $linkLabel }}</a>
            @endif
          </p>
        @endforeach
      </div>
    </div>
    @if($event->bar_dismissible)
      <button type="button" class="event-bar-close" aria-label="Close this message" data-event-bar-close>&times;</button>
      <script>
        (function () {
          var button = document.currentScript.previousElementSibling;
          button.addEventListener('click', function () {
            try { localStorage.setItem(@json($storageKey), 'closed'); } catch (e) {}
            document.documentElement.removeAttribute('data-event-bar');
            button.closest('[data-event-bar-box]').hidden = true;
          });
        })();
      </script>
    @endif
  </aside>
@endif

@if($preview)
  <div class="event-preview-note" lang="en" dir="ltr">
    <strong>Preview</strong>
    <span>{{ $event->name }}: only you see this.</span>
    <form method="POST" action="{{ route('event-themes.preview.stop') }}">
      @csrf
      <button type="submit">Leave preview</button>
    </form>
  </div>
  {{-- Moved to the end of the page: inside a moving header, "fixed" would follow the header. --}}
  <script>document.body.appendChild(document.currentScript.previousElementSibling);</script>
@endif
