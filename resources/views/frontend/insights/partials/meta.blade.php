{{-- Category, then the date ($withDate) or topic, then reading time. Expects $insight. --}}
<p class="trends-meta">
  <span>{{ $insight->category }}</span>
  @if(!empty($withDate) && $insight->published_on)
    <time datetime="{{ $insight->published_on->toDateString() }}">{{ $insight->published_on->format('j M Y') }}</time>
  @elseif($insight->topic)
    {{ $insight->topic }}
  @endif
  @if($insight->reading_minutes)<span class="reading-time">{{ $insight->reading_minutes }} min read</span>@endif
</p>
