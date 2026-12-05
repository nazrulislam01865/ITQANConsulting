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
      Menu {{ \App\Support\Icon::svg('menu', 16) }}
    </button>

    <nav id="site-navigation" aria-label="Main navigation" data-menu>
      @foreach($mainLinks as $link)
        <a href="{{ $link['href'] }}">@include('frontend.partials.site.nav-icon', ['href' => $link['href']]){{ $link['label'] }}</a>
      @endforeach

      @if($moreLinks)
        <div class="nav-more" data-nav-more>
          <button class="nav-more-toggle" type="button" aria-expanded="false" aria-controls="nav-more-list" data-nav-more-toggle>
            More
            {{ \App\Support\Icon::svg('chevron-down', 14, 'nav-more-chevron') }}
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
        <a class="button light nav-menu-cta" href="{{ $site['primary_cta']['href'] }}">@include('frontend.partials.site.icon-calendar'){{ $site['primary_cta']['text'] }} {{ \App\Support\Icon::svg('arrow-up-right', 14) }}</a>
      @endif
    </nav>

    @if(!empty($site['primary_cta']['text']))
      <a class="button light navcta" href="{{ $site['primary_cta']['href'] }}">@include('frontend.partials.site.icon-calendar'){{ $site['primary_cta']['text'] }} {{ \App\Support\Icon::svg('arrow-up-right', 14) }}</a>
    @endif
  </div>
</header>
