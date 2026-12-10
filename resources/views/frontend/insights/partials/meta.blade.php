{{-- Category, then the date ($withDate) or topic, then reading time, in the page's language. Expects $insight. --}}
@php
  $t = app(\Itqan\TranslationEngine\TranslationResolver::class);
  $categoryKey = 'insights.' . strtolower((string) $insight->category);
@endphp
<p class="trends-meta">
  <span>{{ is_array(config('ui_text.' . $categoryKey)) ? $t->pageText($categoryKey) : $insight->category }}</span>
  @if(!empty($withDate) && $insight->published_on)
    <time datetime="{{ $insight->published_on->toDateString() }}">{{ \App\Support\SiteLocale::date($insight->published_on) }}</time>
  @elseif($insight->topic)
    {{ $insight->topic }}
  @endif
  @if($insight->reading_minutes)<span class="reading-time">{{ \Itqan\TranslationEngine\Support\LocalDigits::apply((string) $insight->reading_minutes, app()->getLocale()) }} @ui('insights.min_read')</span>@endif
</p>
