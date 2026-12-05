{{-- "View insights" button, placed just above Contact by home/index.blade.php.
     Text and link come from the Insights section in /admin. --}}
<div class="paper home-insights-cta">
  <div class="wrap">
    <a class="button blue" href="{{ $section['button']['url'] ?: route('insights.index') }}">
      {{ $section['button']['text'] }} {{ \App\Support\Icon::svg('arrow-up-right', 16) }}
    </a>
  </div>
</div>
