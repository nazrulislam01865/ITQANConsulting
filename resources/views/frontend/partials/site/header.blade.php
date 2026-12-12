{{--
  Two-layer header. Links come from Admin > Header menu, in that order:
  - Links to a part of the home page (/#services ...) form the second row.
  - Other links (a product site, /insights) sit in the top row, next to the
    language button and the social icons (Admin > Social links).
  When the page scrolls, the top row slides away and the second row stays at
  the top; the link of the section in view is underlined (site.js).
--}}
@php
  $isSectionLink = fn (array $link): bool => str_starts_with($link['href'], '#') || str_starts_with($link['href'], '/#') || str_starts_with($link['href'], route('home') . '/#') || str_starts_with($link['href'], route('home') . '#') || str_starts_with($link['href'], \App\Support\SiteLocale::homeUrl() . '#');
  $sectionLinks = array_values(array_filter($navigation, $isSectionLink));
  $topLinks = array_values(array_filter($navigation, fn ($link) => ! $isSectionLink($link)));
  $headerSocials = array_values(array_filter($socialLinks ?? [], fn ($social) => ! in_array(trim((string) ($social['url'] ?? '')), ['', '#'], true) && \App\Support\SocialIcon::has((string) ($social['platform'] ?? ''))));
  // Languages from Admin > Translations. One not yet shown on the website is
  // listed for admins (as a preview) and as "coming soon" for everyone else.
  $pageLocale = \App\Support\SiteLocale::current();
  $canPreview = (bool) auth()->user()?->canAccessAdmin();
  $languages = \App\Support\SiteLocale::menu();
  if ($languages->isEmpty()) {
    $languages = collect([['code' => 'en', 'name' => 'English', 'short' => 'EN', 'url' => route('home'), 'public' => true]]);
  }
  $currentLanguage = $languages->firstWhere('code', $pageLocale) ?? $languages->first();
@endphp
<header class="header" data-header>
  {{-- Greeting bar of an event theme (Admin > Event themes); nothing when no event shows --}}
  @eventThemeBar
  <div class="header-top">
    <div class="wrap nav-top">
      <div class="brand-with-pronunciation">
        @include('frontend.partials.site.brand')
        @include('frontend.partials.site.pronunciation')
      </div>

      <div class="header-tools" id="header-tools" data-menu>
        @foreach($topLinks as $link)
          @php
            // Only other websites open in a new tab; our own full addresses
            // (e.g. /bn/insights on translated pages) stay in this tab.
            $external = str_starts_with($link['href'], 'http') && ! str_starts_with($link['href'], url('/'));
            // "Our product: PMwaypoint.com". Chinese writes the colon as "：" (no space), so both are accepted.
            $hasPrefix = preg_match('/^(.*?)(:\s|：)(.*)$/su', $link['label'], $parts) === 1;
            [$prefix, $separator, $name] = $hasPrefix ? [$parts[1], $parts[2], $parts[3]] : [null, '', $link['label']];
          @endphp
          <a class="top-link" href="{{ $link['href'] }}" @if($external) target="_blank" rel="noopener" @endif>
            @include('frontend.partials.site.nav-icon', ['href' => $link['href']])
            <span>@if($prefix){{ $prefix }}{{ $separator }}<strong>{!! preg_replace('/waypoint/i', '<em>$0</em>', e($name)) !!}</strong>@else{{ $name }}@endif</span>
            {{ \App\Support\Icon::svg('arrow-up-right', 14, 'top-link-arrow') }}
          </a>
        @endforeach

        <div class="lang" data-dropdown>
          <button class="lang-toggle" type="button" aria-expanded="false" aria-controls="lang-list" aria-label="@ui('header.language'): {{ $currentLanguage['name'] }}" data-dropdown-toggle>
            {{ \App\Support\Icon::svg('globe', 17) }}
            <span lang="{{ \App\Support\SiteLocale::htmlLang($currentLanguage['code']) }}">{{ $currentLanguage['short'] }}</span>
            {{ \App\Support\Icon::svg('chevron-down', 14, 'lang-chevron') }}
          </button>
          <ul class="lang-list" id="lang-list" data-dropdown-list>
            @foreach($languages as $language)
              @php($htmlLang = \App\Support\SiteLocale::htmlLang($language['code']))
              <li>
                @if($language['code'] === $currentLanguage['code'])
                  <a href="#" aria-current="true" lang="{{ $htmlLang }}" data-dropdown-item>{{ $language['name'] }} {{ \App\Support\Icon::svg('check', 15) }}</a>
                @elseif($language['public'] || $canPreview)
                  <a href="{{ $language['url'] }}" lang="{{ $htmlLang }}" hreflang="{{ $htmlLang }}" data-dropdown-item>
                    <span>{{ $language['name'] }}</span>
                    @unless($language['public'])<small class="lang-badge" lang="en" title="Only admins can see this language for now">Preview</small>@endunless
                  </a>
                @else
                  <span class="lang-soon" lang="{{ $htmlLang }}">{{ $language['name'] }} <small>@ui('header.coming_soon')</small></span>
                @endif
              </li>
            @endforeach
          </ul>
        </div>

        @if($headerSocials)
          <div class="header-socials">
            @foreach($headerSocials as $social)
              <a href="{{ $social['url'] }}" aria-label="{{ $social['label'] ?: ucfirst($social['platform']) }}" title="{{ $social['label'] ?: ucfirst($social['platform']) }}" @if(str_starts_with($social['url'], 'http')) target="_blank" rel="noopener" @endif>
                {{ \App\Support\SocialIcon::svg($social['platform'], 18) }}
              </a>
            @endforeach
          </div>
        @endif

        @if(!empty($site['primary_cta']['text']))
          {{-- The same button as in the bar, shown inside the menu on phones --}}
          <a class="button light nav-menu-cta" href="{{ $site['primary_cta']['href'] }}">@include('frontend.partials.site.icon-calendar'){{ $site['primary_cta']['text'] }} {{ \App\Support\Icon::svg('arrow-up-right', 14) }}</a>
        @endif
      </div>

      @if(!empty($site['primary_cta']['text']))
        <a class="button light navcta" href="{{ $site['primary_cta']['href'] }}">@include('frontend.partials.site.icon-calendar'){{ $site['primary_cta']['text'] }} {{ \App\Support\Icon::svg('arrow-up-right', 14) }}</a>
      @endif

      <button class="menu" type="button" aria-expanded="false" aria-controls="header-tools" data-menu-toggle>
        @ui('general.menu') {{ \App\Support\Icon::svg('menu', 16) }}
      </button>
    </div>
  </div>

  @if($sectionLinks)
    <nav class="header-sub" aria-label="@ui('header.sections')">
      <div class="wrap sub-nav" data-section-nav>
        @foreach($sectionLinks as $link)
          <a href="{{ $link['href'] }}">@include('frontend.partials.site.nav-icon', ['href' => $link['href']])<span>{{ $link['label'] }}</span></a>
        @endforeach
      </div>
    </nav>
  @endif
</header>
