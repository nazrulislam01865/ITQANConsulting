{{-- Layout for the redesigned public pages. Styles live in public/assets/css/site/*.css --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('frontend.partials.favicon')
  <title>@yield('title', $site['name'] ?? 'ITQAN Consulting')</title>
  <meta name="description" content="@yield('description', $site['description'] ?? '')">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/css/site/base.css') }}?v={{ config('landing.asset_version') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/site/layout.css') }}?v={{ config('landing.asset_version') }}">
  @stack('styles')
</head>
<body id="top">
  <a class="skip" href="#main">Skip to content</a>

  @include('frontend.partials.site.header')

  <main id="main">
    @yield('content')
  </main>

  @include('frontend.partials.site.footer')

  <a class="back-to-top" href="#top" aria-label="Back to top" data-back-to-top>{{ \App\Support\Icon::svg('arrow-up', 20) }}</a>

  <script src="{{ asset('assets/js/site.js') }}?v={{ config('landing.asset_version') }}" defer></script>
  @stack('scripts')
</body>
</html>
