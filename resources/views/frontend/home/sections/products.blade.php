<section class="section dark products-home" id="products">
  <div class="wrap">
    @include('frontend.partials.site.section-head', ['section' => $section])

    <div class="products-showcase">
      @foreach($section['items']['product'] ?? [] as $item)
        <article class="project detail-card">
          <div class="project-copy">
            @if($item['badge'])
              <p class="eyebrow">{{ $item['badge'] }}</p>
            @endif
            {{-- When the product has a website, its name shows as a plain text link, not a big heading. --}}
            @if(!empty($item['settings']['site_url']))
              <h3 class="product-name">
                <a class="textlink product-site-link" href="{{ $item['settings']['site_url'] }}" target="_blank" rel="noopener">{{ $item['title'] }} {{ \App\Support\Icon::svg('arrow-up-right', 16) }}</a>
              </h3>
            @else
              <h3>{{ $item['title'] }}</h3>
            @endif
            <p>{{ $item['text'] }}</p>

            @include('frontend.partials.site.laptop', ['image' => $item['image_url'], 'alt' => $item['title']])

            @if(!empty($item['settings']['features']) || !empty($item['settings']['details_blocks']))
              <details class="inline-detail">
                <summary>{{ $item['settings']['details_title'] ?: app(\App\Services\Translation\TranslationResolver::class)->pageText('cards.explore_features') }}</summary>
                @if(!empty($item['settings']['features']))
                  <ol class="flow">
                    @foreach($item['settings']['features'] as $feature)
                      <li>{{ $feature }}</li>
                    @endforeach
                  </ol>
                @endif
                @foreach($item['settings']['details_blocks'] ?? [] as $block)
                  <h4>{{ $block['heading'] }}</h4>
                  <p>{{ $block['text'] }}</p>
                @endforeach
              </details>
            @endif

            @if($item['button'])
              <a class="textlink" href="{{ $item['button']['url'] ?: '#contact' }}">{{ \App\Support\Icon::text($item['button']['text']) }}</a>
            @endif
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
