<section class="section paper work" id="work">
  <div class="wrap">
    @include('frontend.partials.site.section-head', ['section' => $section, 'carousel' => 'work-track'])

    <div class="work-track" id="work-track">
      @foreach($section['items']['project'] ?? [] as $item)
        <article class="project">
          <div class="project-image">
            @if($item['image_url'])
              <img src="{{ $item['image_url'] }}" alt="{{ $item['title'] }}" loading="lazy">
            @else
              <span class="project-placeholder" aria-hidden="true">{{ $item['title'] }}</span>
            @endif
          </div>
          @if($item['badge'])
            <p class="project-category">{{ $item['badge'] }}</p>
          @endif
          <div class="project-copy">
            <h3>{{ $item['title'] }}</h3>
            <p>{{ $item['text'] }}</p>
            @if($item['button'])
              <a href="{{ $item['button']['url'] ?: '#contact' }}">{{ $item['button']['text'] }}</a>
            @endif
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
