<section class="section dark capability-section" id="capabilities">
  <div class="wrap" data-capabilities>
    @include('frontend.partials.site.section-head', ['section' => $section])

    @if(count($section['filters']) > 1)
      <div class="capability-filters" role="group" aria-label="@ui('capabilities.filter')">
        <button type="button" aria-pressed="true" data-capability-filter="all">{{ ($section['settings']['all_label'] ?? '') ?: app(\App\Services\Translation\TranslationResolver::class)->pageText('capabilities.all') }}</button>
        @foreach($section['filters'] as $filter)
          <button type="button" aria-pressed="false" data-capability-filter="{{ $filter['slug'] }}">{{ $filter['label'] }}</button>
        @endforeach
      </div>
    @endif

    <div class="capability-grid" id="capability-track">
      @foreach($section['items']['capability'] ?? [] as $item)
        <article class="capability-card" data-capability="{{ $item['slug'] }}">
          <div class="capability-visual">
            @if($item['image_url'])
              <img src="{{ $item['image_url'] }}" alt="" loading="lazy">
            @endif
          </div>
          <div class="capability-copy">
            <p class="eyebrow">{{ $item['badge'] }}@if($item['subtitle']) · {{ $item['subtitle'] }}@endif</p>
            <h3>{{ $item['title'] }}</h3>
            <p>{{ $item['text'] }}</p>
          </div>
        </article>
      @endforeach
    </div>

    <div class="capability-controls">
      <button type="button" aria-label="@ui('general.previous')" data-carousel-prev="capability-track">{{ \App\Support\Icon::svg('arrow-left') }}</button>
      <button type="button" aria-label="@ui('general.next')" data-carousel-next="capability-track">{{ \App\Support\Icon::svg('arrow-right') }}</button>
    </div>
  </div>
</section>
