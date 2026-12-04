<section class="section technology" id="technology">
  <div class="wrap">
    <div class="tech-intro">
      <div class="tech-intro-copy">
        @if(!empty($section['label']))
          <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
        @endif
        <h2>{!! $section['title'] !!}</h2>
        @if(!empty($section['lead']))
          <p>{{ $section['lead'] }}</p>
        @endif
      </div>

      @if(!empty($section['items']['logo']))
        <div class="tech-logo-wall" aria-label="Technologies we use">
          @foreach($section['items']['logo'] as $item)
            <div class="tech-logo">
              @if($item['image_url'])
                <img src="{{ $item['image_url'] }}" alt="" loading="lazy">
              @endif
              <span>{{ $item['title'] }}</span>
            </div>
          @endforeach
        </div>
      @endif
    </div>

    <div class="tech-layout">
      @if(!empty($section['items']['platform']))
        <div class="tech-stack">
          <h3>{{ $section['settings']['platforms_title'] ?? '' }}</h3>
          <div class="tech-tiles">
            @foreach($section['items']['platform'] as $item)
              <div>
                <span aria-hidden="true">{{ $item['badge'] }}</span>
                <strong>{{ $item['title'] }}</strong>
                <small>{{ $item['text'] }}</small>
              </div>
            @endforeach
          </div>
        </div>
      @endif

      @if(!empty($section['items']['ai_use']))
        <div class="tech-practice">
          <h3>{{ $section['settings']['ai_title'] ?? '' }}</h3>
          @foreach($section['items']['ai_use'] as $index => $item)
            <details @if($index === 0) open @endif>
              <summary>{{ $item['title'] }}</summary>
              <p>{{ $item['text'] }}</p>
            </details>
          @endforeach
        </div>
      @endif
    </div>
  </div>
</section>
