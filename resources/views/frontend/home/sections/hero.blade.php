<section class="hero">
  @php($eventHero = \Itqan\EventThemes\EventTheme::image('hero', 'desktop'))
  @if($eventHero)
    {{-- An event theme's picture (Admin > Event themes) replaces the video until the event ends.
         Phones get the mobile picture when there is one. --}}
    <picture>
      @if($eventHeroMobile = \Itqan\EventThemes\EventTheme::image('hero', 'mobile'))
        <source media="(max-width: 760px)" srcset="{{ $eventHeroMobile }}" width="900" height="1200">
      @endif
      <img class="hero-photo hero-event-photo" src="{{ $eventHero }}" alt="" width="1920" height="1080" fetchpriority="high" decoding="async">
    </picture>
  @elseif(!empty($section['settings']['video']))
    {{-- Video only: no still picture first. It starts loading at once and fades in on its
         first frame (site.js); until then the hero's dark background shows. site.js pauses it
         when it is off screen or the visitor's system asks for less motion. --}}
    <video class="hero-photo" data-hero-video src="{{ $section['settings']['video'] }}"
           muted loop playsinline preload="auto" aria-hidden="true"></video>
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
      {{-- Two identical halves, each repeating the list enough times to be wider than any screen.
           The strip moves by exactly one half, so the loop never shows blank space. --}}
      @foreach([1, 2] as $half)
        <div class="ticker-half">
          @for($copy = 0; $copy < 6; $copy++)
            <span>
              @foreach($section['items']['ticker'] as $item)
                {{ $item['title'] }}<b>{{ \App\Support\Icon::svg('sparkle', 14) }}</b>
              @endforeach
            </span>
          @endfor
        </div>
      @endforeach
    </div>
  </div>
@endif
