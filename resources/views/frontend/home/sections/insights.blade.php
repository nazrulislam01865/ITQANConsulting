{{-- Latest insights: newest published stories from Admin > Insights (LandingPageContentService).
     Renders nothing when there are no published stories. --}}
@php($stories = $section['stories'] ?? collect())
@if($stories->isNotEmpty())
  <section class="section paper home-insights" id="{{ $section['anchor'] ?? 'insights' }}">
    <div class="wrap">
      @include('frontend.partials.site.section-head', ['section' => $section])

      <div class="trends-grid">
        @foreach($stories as $insight)
          @include('frontend.insights.partials.card', ['insight' => $insight, 'withDate' => true])
        @endforeach
      </div>

      @if(!empty($section['button']))
        <a class="button blue home-insights-more" href="{{ $section['button']['url'] ?: route('insights.index') }}">
          {{ $section['button']['text'] }} <span aria-hidden="true">↗</span>
        </a>
      @endif
    </div>
  </section>
@endif
