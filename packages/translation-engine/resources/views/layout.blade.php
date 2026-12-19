{{-- Plain page for the engine's admin screens, for projects that do not set
     config('translation.admin.layout') to their own admin layout.

     Layout contract (for a project's own layout): it must @yield('title') and
     @yield('content'), and print @stack('styles') in the head and
     @stack('scripts') before </body>. The screens bring their own styles
     (config translation.admin.stylesheet) and wrap themselves in .tr-content. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Translations') | {{ config('app.name') }}</title>
  <style>
    body { margin: 0; font-family: system-ui, sans-serif; line-height: 1.5; color: #1f2937; background: #f3f4f6; }
    main { max-width: 1180px; margin: 0 auto; padding: 24px 16px; }
  </style>
  @stack('styles')
</head>
<body>
  <main>
    @if(filled(config('translation.admin.home')))
      <p><a href="{{ url((string) config('translation.admin.home')) }}">← Back to admin</a></p>
    @endif
    @yield('content')
  </main>
  @stack('scripts')
</body>
</html>
