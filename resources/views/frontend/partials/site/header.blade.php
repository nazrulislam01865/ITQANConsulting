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
      @foreach($navigation as $link)
        <a href="{{ $link['href'] }}">@include('frontend.partials.site.nav-icon', ['href' => $link['href']]){{ $link['label'] }}</a>
      @endforeach
    </nav>

    @if(!empty($site['primary_cta']['text']))
      <a class="button light navcta" href="{{ $site['primary_cta']['href'] }}">@include('frontend.partials.site.icon-calendar'){{ $site['primary_cta']['text'] }} <span aria-hidden="true">↗</span></a>
    @endif
  </div>
</header>
