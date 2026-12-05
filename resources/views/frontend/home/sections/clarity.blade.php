@php($situations = $section['items']['situation'] ?? [])
<section class="section dark clarity" id="clarity">
  <div class="wrap">
    @include('frontend.partials.site.section-head', ['section' => $section])

    @if($situations)
      <div class="clarity-grid" data-clarity>
        <div class="situations" role="group" aria-label="{{ strip_tags($section['title']) }}">
          @foreach($situations as $index => $item)
            <button type="button" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="clarity-answer-{{ $item['id'] }}" data-clarity-option="{{ $item['id'] }}">
              <span>{{ $item['title'] }}</span>{{ \App\Support\Icon::svg('arrow-up-right', 16) }}
            </button>
          @endforeach
        </div>

        @foreach($situations as $index => $item)
          <div class="response" id="clarity-answer-{{ $item['id'] }}" data-clarity-answer="{{ $item['id'] }}" aria-live="polite" @if($index !== 0) hidden @endif>
            @if(!empty($section['settings']['response_label']))
              <p class="eyebrow"><i></i>{{ $section['settings']['response_label'] }}</p>
            @endif
            <h3>{{ $item['subtitle'] }}</h3>
            <p>{{ $item['text'] }}</p>
            @if(!empty($item['settings']['tags']))
              <div class="tags">
                @foreach($item['settings']['tags'] as $tag)
                  <span>{{ $tag }}</span>
                @endforeach
              </div>
            @endif
            @if($item['button'])
              <a class="textlink" href="{{ $item['button']['url'] ?: '#contact' }}">{{ \App\Support\Icon::text($item['button']['text']) }}</a>
            @endif
          </div>
        @endforeach
      </div>
    @endif
  </div>
</section>
