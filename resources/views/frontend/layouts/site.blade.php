{{-- Layout for the redesigned public pages. Styles live in public/assets/css/site/*.css --}}
<!DOCTYPE html>
@php
  $pageLocale = \App\Support\SiteLocale::current();
  $isTranslated = \App\Support\SiteLocale::isTranslated();
@endphp
<html lang="{{ \App\Support\SiteLocale::htmlLang() }}" dir="{{ \App\Support\SiteLocale::direction() }}"{!! ($typo = $isTranslated ? \App\Support\SiteLocale::typography() : null) ? ' data-typo="' . e($typo['group']) . '"' : '' !!}@eventThemeAttributes>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('frontend.partials.favicon')
  <title>@yield('title', $site['name'] ?? 'ITQAN Consulting')</title>
  <meta name="description" content="@yield('description', $site['description'] ?? '')">
  @if(! empty($languagePreview))
    {{-- A language that is not public yet: only admins see it, search engines must not list it --}}
    <meta name="robots" content="noindex, nofollow">
  @elseif(request()->routeIs('home', 'home.localized', 'insights.*') && ($alternates = \App\Support\SiteLocale::menu()->where('public', true))->count() > 1)
    {{-- The same page in the other public languages, for search engines --}}
    @foreach($alternates as $alternate)
      <link rel="alternate" hreflang="{{ \App\Support\SiteLocale::htmlLang($alternate['code']) }}" href="{{ $alternate['url'] }}">
    @endforeach
  @endif
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700{!! ($pageFont = \App\Support\SiteLocale::font()) ? '&family=' . str_replace('%20', '+', rawurlencode($pageFont)) . ':wght@400;500;600;700' : '' !!}&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/css/site/base.css') }}?v={{ config('landing.asset_version') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/site/layout.css') }}?v={{ config('landing.asset_version') }}">
  @if($isTranslated)
    @php($fonts = array_values(array_filter([$pageFont, ...($typo['fonts'] ?? [])])))
    @if($fonts || $typo)
      {{-- The language's font (Admin > Translations > Languages) and how its writing system is set
           (Scripts::typography). Nothing here is written per language; languages.css only reads these. --}}
      <style>:root:root {
        @if($fonts)
        --headline: "Space Grotesk", @foreach($fonts as $font)"{{ $font }}", @endforeach sans-serif;
        --body: Inter, @foreach($fonts as $font)"{{ $font }}", @endforeach sans-serif;
        @endif
        @if($typo)
        --t-heading-lh: {{ $typo['heading_line_height'] }}; --t-body-lh: {{ $typo['body_line_height'] }}; --t-ls: {{ $typo['letter_spacing'] }};
        --t-hero-vw: {{ $typo['hero_vw'] }}; --t-hero-svh: {{ $typo['hero_svh'] }}; --t-hero-lh: {{ $typo['hero_line_height'] }};
        @endif
      }</style>
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/site/languages.css') }}?v={{ config('landing.asset_version') }}">
  @endif
  @stack('styles')
  {{-- Event theme (Admin > Event themes): its stylesheet comes last, and only while an event shows --}}
  @eventThemeHead
</head>
<body id="top">
  <a class="skip" href="#main">@ui('general.skip_to_content')</a>

  @include('frontend.partials.site.header')

  {{-- Banner of an event theme (Admin > Event themes); nothing when the event has none --}}
  @eventThemeBanner

  <main id="main">
    @yield('content')
  </main>

  @include('frontend.partials.site.footer')

  @if(! empty($languagePreview))
    <aside class="language-preview" lang="en" aria-label="Preview">
      <p>
        <strong>Preview</strong>
        <span class="language-preview-long">{{ $languagePreview->name }} is not shown to visitors yet. Only signed-in admins can open this page.</span>
        <span class="language-preview-short">Admins only</span>
      </p>
      <a href="{{ route('translation-engine.index') }}">Translations</a>
      <button type="button" aria-label="Hide this note" onclick="this.parentElement.hidden = true">{{ \App\Support\Icon::svg('x', 16) }}</button>
    </aside>
  @endif

  <a class="back-to-top" href="#top" aria-label="@ui('general.back_to_top')" data-back-to-top>{{ \App\Support\Icon::svg('arrow-up', 20) }}</a>

  <script src="{{ asset('assets/js/site.js') }}?v={{ config('landing.asset_version') }}" defer></script>
  @stack('scripts')
  @eventThemeAmbient
</body>
</html>
