<section class="paper founder-section" id="founder">
  <div class="wrap">
    <div class="founder-card">
      <div class="founder-bio">
        @if(!empty($section['label']))
          <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
        @endif
        <div class="about-founder-name">
          <h3>
            @if(!empty($section['settings']['profile_url']))
              <a href="{{ $section['settings']['profile_url'] }}">{!! $section['title'] !!}</a>
            @else
              {!! $section['title'] !!}
            @endif
          </h3>
          @if(!empty($section['settings']['linkedin_url']))
            <a class="about-founder-link" href="{{ $section['settings']['linkedin_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ strip_tags($section['title']) }} on LinkedIn (opens in a new tab)">
              @include('frontend.partials.site.icon-linkedin')
            </a>
          @endif
        </div>
        @foreach($section['paragraphs'] as $paragraph)
          <p>{{ $paragraph }}</p>
        @endforeach
        @include('frontend.partials.site.download', ['section' => $section])
      </div>

      @if(!empty($section['settings']['image']))
        <div class="founder-photo">
          <img src="{{ $section['settings']['image'] }}" alt="" loading="lazy" decoding="async">
        </div>
      @endif
    </div>

    @if(!empty($section['items']['stat']))
      @if(!empty($section['settings']['stats_title']))
        <h3 class="founder-stats-title">{{ $section['settings']['stats_title'] }}</h3>
      @endif
      <dl class="founder-stats">
        @foreach($section['items']['stat'] as $item)
          <div>
            <dt>{{ $item['text'] }}</dt>
            <dd>{{ $item['title'] }}</dd>
            @if(!empty($item['badge']))
              <span class="founder-stat-icon" aria-hidden="true">{{ \App\Support\Icon::badge($item['badge'], 20) }}</span>
            @endif
          </div>
        @endforeach
      </dl>
    @endif
  </div>
</section>
