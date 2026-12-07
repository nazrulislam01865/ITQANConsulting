<section class="section paper about-section" id="about">
  <div class="wrap">
    <div class="about-story">
      <div class="about-story-copy">
        @if(!empty($section['label']))
          <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
        @endif
        <h2>{!! $section['title'] !!}</h2>
        @if(!empty($section['lead']))
          <p>{{ $section['lead'] }}</p>
        @endif
        @include('frontend.partials.site.download', ['section' => $section])
      </div>

      <figure class="about-photo">
        @if(!empty($section['settings']['image']))
          <img src="{{ $section['settings']['image'] }}" alt="" loading="lazy">
        @endif
        @if(!empty($section['settings']['image_caption']))
          <figcaption>{{ $section['settings']['image_caption'] }}</figcaption>
        @endif
      </figure>
    </div>

    @if(!empty($section['items']['stat']))
      <div class="about-stats">
        <h3>{{ $section['settings']['stats_title'] ?? '' }}</h3>
        <dl class="about-stats-grid">
          @foreach($section['items']['stat'] as $item)
            <div class="about-stat">
              <dt>{{ $item['text'] }}</dt>
              <dd>{{ $item['title'] }}</dd>
              @if($item['subtitle'])
                <dd class="about-stat-note">{{ $item['subtitle'] }}</dd>
              @endif
            </div>
          @endforeach
        </dl>
      </div>
    @endif

    @if(!empty($section['items']['principle']))
      <div class="about-principles">
        <h3>{{ $section['settings']['principles_title'] ?? '' }}</h3>
        {{-- Three columns: a rule on top, the number (01, 02...) and an outline icon, then title and text --}}
        <ol class="about-principle-grid">
          @foreach($section['items']['principle'] as $item)
            <li>
              <div class="about-principle-top">
                <span class="about-principle-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                @if(!empty($item['badge']))
                  <span class="about-principle-icon" aria-hidden="true">{{ \App\Support\Icon::badge($item['badge'], 30) }}</span>
                @endif
              </div>
              <h4>{{ $item['title'] }}</h4>
              <p>{{ $item['text'] }}</p>
            </li>
          @endforeach
        </ol>
      </div>
    @endif
  </div>
</section>
