{{-- One story card. Used on /insights and in the home page "Latest insights" section.
     Expects $insight. Optional $withDate shows the publish date in the meta line.
     Links stay in the page's language; the category filter value stays English. --}}
<article class="trends-card" data-category="{{ $insight->category }}" data-search="{{ mb_strtolower($insight->title . ' ' . $insight->topic . ' ' . $insight->excerpt) }}">
  <a class="trends-card-media" href="{{ \App\Support\SiteLocale::insightUrl($insight) }}" aria-label="{{ $insight->title }}">
    @if($insight->imageUrl())
      <img src="{{ $insight->imageUrl() }}" alt="" loading="lazy">
    @endif
  </a>
  <div>
    @include('frontend.insights.partials.meta', ['insight' => $insight, 'withDate' => $withDate ?? false])
    <h3><a href="{{ \App\Support\SiteLocale::insightUrl($insight) }}">{{ $insight->title }}</a></h3>
    <p>{{ $insight->excerpt }}</p>
  </div>
</article>
