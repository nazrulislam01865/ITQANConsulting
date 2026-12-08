{{-- Section label, headline and optional intro. Expects $section. Optional $carousel = id of a scroll track to get arrow buttons. --}}
<div class="section-head">
  <div>
    @if(!empty($section['label']))
      <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
    @endif
    @if(!empty($section['title']))
      <h2>{!! $section['title'] !!}</h2>
    @endif
  </div>
  @if(!empty($lead ?? $section['lead']))
    <p>{{ $lead ?? $section['lead'] }}</p>
  @endif
  @if(!empty($carousel))
    <div class="carousel-controls">
      <button type="button" aria-label="@ui('general.previous')" data-carousel-prev="{{ $carousel }}">{{ \App\Support\Icon::svg('arrow-left') }}</button>
      <button type="button" aria-label="@ui('general.next')" data-carousel-next="{{ $carousel }}">{{ \App\Support\Icon::svg('arrow-right') }}</button>
    </div>
  @endif
</div>
