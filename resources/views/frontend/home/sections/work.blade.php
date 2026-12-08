<section class="section paper work" id="work">
  <div class="wrap">
    @include('frontend.partials.site.section-head', ['section' => $section, 'carousel' => 'work-track'])

    <div class="work-track" id="work-track">
      @foreach($section['items']['project'] ?? [] as $item)
        <article class="project">
          @include('frontend.partials.site.laptop', ['image' => $item['image_url'], 'alt' => $item['title']])

          @if($item['badge'])
            <p class="project-category">{{ $item['badge'] }}</p>
          @endif
          <div class="project-copy">
            <h3>{{ $item['title'] }}</h3>
            <p>{{ $item['text'] }}</p>

            @if(!empty($item['settings']['details_blocks']) || !empty($item['settings']['steps']))
              <details class="inline-detail card-detail">
                <summary>{{ $item['settings']['details_title'] ?: app(\App\Services\Translation\TranslationResolver::class)->pageText('cards.read_case_study') }}</summary>
                @if(!empty($item['settings']['steps']))
                  <ol class="flow">
                    @foreach($item['settings']['steps'] as $step)
                      <li>{{ $step }}</li>
                    @endforeach
                  </ol>
                @endif
                @foreach($item['settings']['details_blocks'] ?? [] as $block)
                  <h4>{{ $block['heading'] }}</h4>
                  <p>{{ $block['text'] }}</p>
                @endforeach
                @if($item['button'])
                  <a class="textlink" href="{{ $item['button']['url'] ?: '#contact' }}">{{ \App\Support\Icon::text($item['button']['text']) }}</a>
                @endif
              </details>
            @elseif($item['button'])
              <a class="textlink" href="{{ $item['button']['url'] ?: '#contact' }}">{{ \App\Support\Icon::text($item['button']['text']) }}</a>
            @endif
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
