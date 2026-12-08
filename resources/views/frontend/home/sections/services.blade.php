<section class="section paper" id="services">
  <div class="wrap">
    @include('frontend.partials.site.section-head', ['section' => $section])

    <div class="services">
      @foreach($section['items']['service'] ?? [] as $item)
        <article class="service {{ $item['image_url'] ? 'feature' : 'pale' }}">
          @if($item['image_url'])
            <img src="{{ $item['image_url'] }}" alt="" loading="lazy">
          @endif
          <div class="service-body">
            @if($item['badge'])
              <span class="service-icon" aria-hidden="true">{{ \App\Support\Icon::badge($item['badge'], 20) }}</span>
            @endif
            <h3>{{ $item['title'] }}</h3>
            <p>{{ $item['text'] }}</p>
          </div>

          @if(!empty($item['settings']['details_text']) || !empty($item['settings']['details_points']))
            <details class="inline-detail card-detail">
              <summary>{{ $item['settings']['details_title'] ?: app(\App\Services\Translation\TranslationResolver::class)->pageText('cards.whats_included') }}</summary>
              @if(!empty($item['settings']['details_text']))
                <p>{{ $item['settings']['details_text'] }}</p>
              @endif
              @if(!empty($item['settings']['details_points']))
                <ul>
                  @foreach($item['settings']['details_points'] as $point)
                    <li>{{ $point }}</li>
                  @endforeach
                </ul>
              @endif
            </details>
          @endif
        </article>
      @endforeach
    </div>
  </div>
</section>
