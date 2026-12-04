<p class="trends-meta">
  <span>{{ $insight->category }}</span>
  @if($insight->topic) {{ $insight->topic }} @endif
  @if($insight->reading_minutes)<span class="reading-time">{{ $insight->reading_minutes }} min read</span>@endif
</p>
