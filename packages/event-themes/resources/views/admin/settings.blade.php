@extends(config('event-themes.admin.layout'))

@section('title', 'Event theme settings')
@section('inline_errors', '1')

@section('content')
<div class="page-head">
  <div>
    <h2>Settings.</h2>
    <p>Pause every event at once, and see how the module is set up for this website.</p>
  </div>
</div>

@include('event-themes::admin.partials.top')

<form class="et-step" method="POST" action="{{ route('event-themes.settings.update') }}">
  @csrf
  @method('PUT')
  <h3>Pause all event themes</h3>
  <p>While paused, no event shows and the website keeps its normal design. Events and their dates stay as they are.</p>
  <label class="check-row"><input type="checkbox" name="paused" value="1" @checked($paused)> Paused</label>
  <button class="btn primary" type="submit">Save</button>
</form>

<section class="et-step">
  <h3>From the config file</h3>
  <p>These are set by the developer in config/event-themes.php (and .env), not here.</p>
  <ul class="et-small" style="line-height: 1.8">
    <li>Master switch (EVENT_THEMES): <strong>{{ config('event-themes.enabled', true) ? 'on' : 'off' }}</strong></li>
    <li>Timezone for times: <strong>{{ \Itqan\EventThemes\Models\ThemeEvent::timezone() }}</strong></li>
    <li>Images: {{ implode(', ', (array) config('event-themes.images.mimes', [])) }}, up to {{ (int) config('event-themes.images.max_kb', 1024) }} KB, stored on the “{{ config('event-themes.images.disk', 'public') }}” disk</li>
    <li>Readability minimum: {{ config('event-themes.contrast_minimum', 4.5) }} : 1</li>
    <li>Live event remembered for up to {{ (int) config('event-themes.cache_seconds', 60) }} seconds (never past a start or end time)</li>
  </ul>
  <h3 style="margin-top: 16px">Page areas ({{ count($areas) }})</h3>
  <ul class="et-small" style="line-height: 1.8">
    @foreach($areas as $area)
      <li><strong>{{ $area['label'] }}</strong> <span class="et-muted">({{ $area['key'] }}): {{ count($area['colors']) }} colours{{ $area['images'] ? ', ' . count($area['images']) . ' images' : '' }}{{ $area['art'] ? ', decoration' : '' }}</span></li>
    @endforeach
  </ul>
</section>
@endsection
