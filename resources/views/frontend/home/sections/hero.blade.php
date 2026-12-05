<section class="hero">
  @if(!empty($section['settings']['video']))
    {{-- The video file is only loaded by site.js when the hero is on screen and motion is allowed. --}}
    <video class="hero-photo" data-hero-video data-src="{{ $section['settings']['video'] }}"
           @if(!empty($section['settings']['image'])) poster="{{ $section['settings']['image'] }}" @endif
           muted loop playsinline preload="none" aria-hidden="true"></video>
  @elseif(!empty($section['settings']['image']))
    <img class="hero-photo" src="{{ $section['settings']['image'] }}" alt="" fetchpriority="high">
  @endif
  <div class="hero-shade"></div>

  <div class="wrap hero-inner">
    <div class="hero-copy">
      @if(!empty($section['label']))
        <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
      @endif
      <h1>{!! $section['title'] !!}</h1>
      @if(!empty($section['lead']))
        <p class="hero-deck">{{ $section['lead'] }}</p>
      @endif

      @if(!empty($section['items']['button']))
        <div class="actions">
          @foreach($section['items']['button'] as $item)
            @include('frontend.partials.site.button', ['button' => $item['button'], 'icon' => $item['badge']])
          @endforeach
        </div>
      @endif
    </div>

    @if(!empty($section['settings']['note_title']))
      <a class="hero-note" href="{{ $section['settings']['note_url'] ?: '#clarity' }}">
        <span class="note-icon">{{ \App\Support\Icon::svg('arrow-down-right') }}</span>
        <span>
          <small>{{ $section['settings']['note_label'] }}</small>
          <strong>{{ $section['settings']['note_title'] }}</strong>
        </span>
      </a>
    @endif
  </div>
</section>

@if(!empty($section['items']['ticker']))
  <div class="ticker" aria-hidden="true">
    <div class="ticker-track">
      {{-- The list is printed twice so the strip can loop without a gap. --}}
      @foreach([1, 2] as $copy)
        <span>
          @foreach($section['items']['ticker'] as $item)
            {{ $item['title'] }}<b>{{ \App\Support\Icon::svg('sparkle', 14) }}</b>
          @endforeach
        </span>
      @endforeach
    </div>
  </div>
@endif
