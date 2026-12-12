@extends(config('event-themes.admin.layout'))

@section('title', 'Motion')
@section('inline_errors', '1')

@section('content')
<div class="page-head">
  <div>
    <h2>Motion.</h2>
    <p>Small, standard animations for the header, footer, buttons and page. They always run, not only during an event. Only movement and fading are used, so they stay smooth, and nothing moves for visitors who ask their device for less motion.</p>
  </div>
</div>

@include('event-themes::admin.partials.top')

@if(! $enabled)
  <div class="et-note et-note-warn">Motion is switched off in the config file (event-themes.motion.enabled), so nothing below shows.</div>
@endif

@if($groups === [])
  <div class="et-empty"><p>This website has not listed any effects yet.</p></div>
@else
<form method="POST" action="{{ route('event-themes.motion.update') }}">
  @csrf
  @method('PUT')

  @foreach($groups as $group => $effects)
    <section class="et-step">
      <h3>{{ $group }}</h3>
      @foreach($effects as $key => $effect)
        <label class="et-effect">
          <input type="checkbox" name="effects[]" value="{{ $key }}" @checked($saved['effects'][$key] ?? $effect['default'])>
          <span>
            <strong>{{ $effect['label'] }}</strong>
            <span class="et-muted et-small">{{ $effect['help'] ?? $kinds[$effect['kind']] }}</span>
          </span>
        </label>
      @endforeach
    </section>
  @endforeach

  <section class="et-step">
    <h3>Festive effects</h3>
    <p>Snow, stars, petals and sparkles drawn over the page during an event that picks one (set in the preset or the event). Nothing shows for visitors who ask their device for less motion.</p>
    <label class="et-effect">
      <input type="checkbox" name="festive_on" value="1" @checked($festive['on'])>
      <span><strong>Show festive effects</strong><span class="et-muted et-small">Off here means no event shows one, whatever its settings.</span></span>
    </label>
    <div class="field" style="max-width: 260px; margin-top: 12px">
      <label for="festive-density">How many</label>
      <select id="festive-density" name="festive_density">
        @foreach($densities as $value => [$label])
          <option value="{{ $value }}" @selected($festive['density'] === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <p class="et-muted et-small" style="margin-top: 14px">Choose which effects an event can use:</p>
    @forelse($festiveEffects as $key => $effect)
      <label class="et-effect">
        <input type="checkbox" name="festive_kinds[]" value="{{ $key }}" @checked($festive['kinds'][$key] ?? $effect['default'])>
        <span>
          <strong>{{ $effect['label'] }}</strong>
          @if($effect['help'])<span class="et-muted et-small">{{ $effect['help'] }}</span>@endif
        </span>
      </label>
    @empty
      <p class="et-muted">No festive effects are listed in the config file (event-themes.festive.effects).</p>
    @endforelse
  </section>

  <section class="et-step">
    <h3>Speed</h3>
    <p>How quickly the hover effects play. Scroll effects follow the visitor’s scrolling, so they are not affected.</p>
    <div class="field" style="max-width: 260px">
      <label for="motion-speed">Hover speed</label>
      <select id="motion-speed" name="speed">
        @foreach($speeds as $value => [$label])
          <option value="{{ $value }}" @selected($saved['speed'] === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
  </section>

  <div class="et-sticky">
    <button class="btn primary" type="submit">Save motion</button>
    <span class="et-muted et-small">Scroll-linked effects (reveal, header shadow, reading bar) work in Chrome, Edge and Safari 26 or newer. Other browsers show the normal page.</span>
  </div>
</form>
@endif

<style>
  .et-effect { display: flex; align-items: flex-start; gap: 12px; padding: 11px 0; border-top: 1px solid #ffffff14; cursor: pointer; }
  .et-effect:first-of-type { border-top: 0; }
  .et-effect input { flex: none; width: 20px; height: 20px; margin-top: 2px; }
  .et-effect span span { display: block; }
</style>
@endsection
