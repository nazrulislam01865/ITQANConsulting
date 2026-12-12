@extends(config('event-themes.admin.layout'))

@section('title', 'Preview: ' . $event->name)
@section('inline_errors', '1')

@section('content')
<div class="page-head">
  <div>
    <h2>Preview: {{ $event->name }}.</h2>
    <p>The real website with this event, shown only in your browser for the next {{ (int) config('event-themes.preview.minutes', 120) }} minutes. Visitors still see {{ $event->status() === 'live' ? 'this event' : 'what is scheduled' }}. Check hover, keyboard focus and the reduced-motion setting too.</p>
  </div>
  <div class="button-row">
    <a class="btn" href="{{ route('event-themes.events.edit', $event) }}">← Back to the event</a>
    <form method="POST" action="{{ route('event-themes.preview.stop') }}" style="margin: 0">
      @csrf
      <button class="btn" type="submit">Leave preview</button>
    </form>
  </div>
</div>

@include('event-themes::admin.partials.top')

<div class="et-preview-tools">
  <div class="et-device" role="group" aria-label="Screen size">
    <button type="button" aria-pressed="true" data-et-device="desktop">Desktop</button>
    <button type="button" aria-pressed="false" data-et-device="mobile">Mobile</button>
  </div>
  <a class="btn small" href="{{ $url }}" target="_blank" rel="noopener">Open in a new tab ↗</a>
</div>
<div class="et-frame-wrap" data-et-frame>
  <iframe src="{{ $url }}" title="Website preview with {{ $event->name }}"></iframe>
</div>

<script>
  document.querySelectorAll('[data-et-device]').forEach(function (button) {
    button.addEventListener('click', function () {
      document.querySelectorAll('[data-et-device]').forEach(function (b) { b.setAttribute('aria-pressed', b === button ? 'true' : 'false'); });
      document.querySelector('[data-et-frame]').classList.toggle('is-mobile', button.dataset.etDevice === 'mobile');
    });
  });
</script>
@endsection
