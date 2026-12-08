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

      {{-- Normally the button shows just above Contact (insights-button.blade.php). It stays here only when Contact is hidden. --}}
      @if(!empty($section['button']) && !isset($sections['contact']))
        <a class="button blue home-insights-more" href="{{ $section['button']['url'] ?: \App\Support\SiteLocale::insightsUrl() }}">
          {{ $section['button']['text'] }} {{ \App\Support\Icon::svg('arrow-up-right', 16) }}
        </a>
      @endif
    </div>
  </section>
@endif
