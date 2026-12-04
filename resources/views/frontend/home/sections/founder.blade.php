<section class="paper founder-section" id="founder">
  <div class="wrap">
    <div class="about-lead">
      <div class="about-lead-bio">
        @if(!empty($section['label']))
          <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
        @endif
        <h3>
          @if(!empty($section['settings']['profile_url']))
            <a href="{{ $section['settings']['profile_url'] }}">{!! $section['title'] !!}</a>
          @else
            {!! $section['title'] !!}
          @endif
        </h3>
        @foreach($section['paragraphs'] as $paragraph)
          <p>{{ $paragraph }}</p>
        @endforeach
        @include('frontend.partials.site.download', ['section' => $section])
      </div>

      @if(!empty($section['items']['stat']))
        <dl class="about-experience">
          @foreach($section['items']['stat'] as $index => $item)
            <div class="{{ $index === 0 ? 'about-experience-years' : '' }}">
              <dt>{{ $item['text'] }}</dt>
              <dd>{{ $item['title'] }}</dd>
            </div>
          @endforeach
        </dl>
      @endif
    </div>
  </div>
</section>
