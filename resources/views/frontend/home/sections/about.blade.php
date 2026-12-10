{{--
  About: headline and photo, how we started, mission and vision, the journey timeline,
  ITQAN in numbers, and what to expect. The photo is the upload from Admin > Home Page,
  else the placeholder. Timeline controls and the number count-up live in site.js.
--}}
@php
  $about = $section['settings'];
  $milestones = $section['items']['milestone'] ?? [];
@endphp
<section class="section paper about-section" id="about">
  <div class="wrap">
    <div class="about-hero">
      <div class="about-hero-copy">
        @if(!empty($section['label']))
          <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
        @endif
        <h2>{!! $section['title'] !!}</h2>
        @if(!empty($section['lead']))
          <p class="about-intro">{{ $section['lead'] }}</p>
        @endif
        @include('frontend.partials.site.download', ['section' => $section])
      </div>

      <figure class="about-photo">
        @if(!empty($about['image']))
          <img src="{{ $about['image'] }}" alt="" width="1200" height="750" loading="lazy">
        @endif
        @if(!empty($about['image_caption']))
          <figcaption>{{ $about['image_caption'] }}</figcaption>
        @endif
      </figure>
    </div>

    @if(!empty($about['story_title']) || !empty($about['story_text']))
      <div class="about-story">
        <h3>{{ $about['story_title'] ?? '' }}</h3>
        <div>
          @foreach($about['story_text'] ?? [] as $paragraph)
            <p>{{ $paragraph }}</p>
          @endforeach
        </div>
      </div>
    @endif

    @if(!empty($about['mission_text']) || !empty($about['vision_text']))
      <div class="about-purpose">
        @foreach(['mission' => 'target', 'vision' => 'mountain-snow'] as $key => $icon)
          @if(!empty($about[$key . '_text']))
            <article>
              <span class="about-purpose-icon" aria-hidden="true">{{ \App\Support\Icon::svg($icon, 27) }}</span>
              <div>
                <h3>{{ $about[$key . '_title'] ?? '' }}</h3>
                <p>{{ $about[$key . '_text'] }}</p>
              </div>
            </article>
          @endif
        @endforeach
      </div>
    @endif

    @if($milestones)
      <div class="about-journey" data-timeline>
        <div class="about-journey-intro">
          <h3>{{ $about['journey_title'] ?? '' }}</h3>
          @if(!empty($about['journey_help']))
            <p id="journey-help">{{ $about['journey_help'] }}</p>
          @endif
          <div class="about-journey-controls" role="group" aria-label="@ui('about.timeline')">
            <button type="button" aria-label="@ui('about.previous_milestone')" title="@ui('about.previous_milestone')" data-timeline-prev disabled>{{ \App\Support\Icon::svg('chevron-up', 20) }}</button>
            <output aria-label="@ui('about.timeline_position')" data-timeline-position>{{ \Itqan\TranslationEngine\Support\LocalDigits::apply('1 / ' . count($milestones), app()->getLocale()) }}</output>
            <button type="button" aria-label="@ui('about.next_milestone')" title="@ui('about.next_milestone')" data-timeline-next>{{ \App\Support\Icon::svg('chevron-down', 20) }}</button>
          </div>
        </div>
        <div class="about-journey-window" tabindex="0" role="region" aria-label="@ui('about.milestones')" aria-describedby="journey-help" data-timeline-window>
          <ol class="about-journey-events">
            @foreach($milestones as $item)
              <li @class(['active' => $loop->first])>
                @if($item['subtitle'])<span class="about-journey-date">{{ $item['subtitle'] }}</span>@endif
                <h4>{{ $item['title'] }}</h4>
                @if($item['text'])<p>{{ $item['text'] }}</p>@endif
              </li>
            @endforeach
          </ol>
        </div>
      </div>
    @endif

    @if(!empty($section['items']['stat']))
      <div class="about-stats">
        <h3>{{ $about['stats_title'] ?? '' }}</h3>
        <div class="about-metrics">
          @foreach($section['items']['stat'] as $item)
            @php($counts = preg_match('/^(\d+)(\D*)$/', \Itqan\TranslationEngine\Support\LocalDigits::toLatin(trim((string) $item['title'])), $match))
            <article>
              <strong @if($counts) data-count="{{ $match[1] }}" @if($match[2] !== '') data-suffix="{{ $match[2] }}" @endif @endif>{{ $item['title'] }}</strong>
              <p>{{ $item['text'] }}</p>
              @if($item['subtitle'])<small>{{ $item['subtitle'] }}</small>@endif
            </article>
          @endforeach
        </div>
      </div>
    @endif

    @if(!empty($section['items']['principle']))
      <div class="about-principles">
        <h3>{{ $about['principles_title'] ?? '' }}</h3>
        <div class="about-principle-grid">
          @foreach($section['items']['principle'] as $item)
            <article>
              @if(!empty($item['badge']))
                <span class="about-principle-icon" aria-hidden="true">{{ \App\Support\Icon::badge($item['badge'], 22) }}</span>
              @endif
              <h4>{{ $item['title'] }}</h4>
              <p>{{ $item['text'] }}</p>
            </article>
          @endforeach
        </div>
      </div>
    @endif
  </div>
</section>
