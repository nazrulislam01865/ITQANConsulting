<a class="brand" href="{{ \App\Support\SiteLocale::homeUrl() }}#top" aria-label="{{ $site['name'] ?? 'ITQAN Consulting' }} home">
  @if($eventLogo = \Itqan\EventThemes\EventTheme::image('header', 'logo'))
    {{-- An event theme's approved logo (Admin > Event themes), shown as it is --}}
    <img class="brand-event-logo" src="{{ $eventLogo }}" alt="{{ $site['name'] ?? 'ITQAN Consulting' }}">
  @elseif(!empty($site['logo_url']))
    <img src="{{ $site['logo_url'] }}" alt="{{ $site['name'] ?? 'ITQAN Consulting' }}">
  @else
    <span class="mark">{{ $site['mark'] ?? 'IC' }}</span>
    <span>ITQAN<small>CONSULTING</small></span>
  @endif
</a>
