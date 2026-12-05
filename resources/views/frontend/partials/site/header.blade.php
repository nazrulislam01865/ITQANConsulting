{{-- Top navigation. Links come from Admin > Header menu, in that order.
     The first five show in the bar; any others go under "More". --}}
@php($mainLinks = array_slice($navigation, 0, 5))
@php($moreLinks = array_slice($navigation, 5))
<header class="header">
  <div class="wrap nav">
    <div class="brand-with-pronunciation">
      @include('frontend.partials.site.brand')
      @include('frontend.partials.site.pronunciation')
    </div>

    <button class="menu" type="button" aria-expanded="false" aria-controls="site-navigation" data-menu-toggle>
      Menu <span aria-hidden="true">☰</span>
    </button>

    <nav id="site-navigation" aria-label="Main navigation" data-menu>
      @foreach($mainLinks as $link)
        <a href="{{ $link['href'] }}">@include('frontend.partials.site.nav-icon', ['href' => $link['href']]){{ $link['label'] }}</a>
      @endforeach

      @if($moreLinks)
        <div class="nav-more" data-nav-more>
          <button class="nav-more-toggle" type="button" aria-expanded="false" aria-controls="nav-more-list" data-nav-more-toggle>
            More
            <svg class="nav-more-chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="nav-more-list" id="nav-more-list" data-nav-more-list>
            @foreach($moreLinks as $link)
              <a href="{{ $link['href'] }}">@include('frontend.partials.site.nav-icon', ['href' => $link['href']]){{ $link['label'] }}</a>
            @endforeach
          </div>
        </div>
      @endif

      @if(!empty($site['primary_cta']['text']))
        {{-- Same button as the one in the bar, shown inside the menu on smaller screens --}}
        <a class="button light nav-menu-cta" href="{{ $site['primary_cta']['href'] }}">@include('frontend.partials.site.icon-calendar'){{ $site['primary_cta']['text'] }} <span aria-hidden="true">↗</span></a>
      @endif
    </nav>

    @if(!empty($site['primary_cta']['text']))
      <a class="button light navcta" href="{{ $site['primary_cta']['href'] }}">@include('frontend.partials.site.icon-calendar'){{ $site['primary_cta']['text'] }} <span aria-hidden="true">↗</span></a>
    @endif
  </div>
</header>
