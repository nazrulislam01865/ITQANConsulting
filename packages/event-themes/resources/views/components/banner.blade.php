{{-- The event's banner picture (EventTheme::banner(), @eventThemeBanner). Phones get the mobile picture when there is one. --}}
@php($link = trim((string) $event->link_url))
<div class="event-banner" data-event-banner>
  @if($link !== '')
    <a href="{{ $link }}" aria-label="{{ $event->name }}">@include('event-themes::components.banner-picture')</a>
  @else
    @include('event-themes::components.banner-picture')
  @endif
</div>
