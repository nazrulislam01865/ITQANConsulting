{{-- Plain page for the module's admin screens, for projects that do not set
     config('event-themes.admin.layout') to their own admin layout. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Event themes') | {{ config('app.name') }}</title>
  <style>
    body { margin: 0; font: 15px/1.5 system-ui, sans-serif; color: #e5e7eb; background: #0b1220; }
    main { max-width: 1180px; margin: 0 auto; padding: 24px; }
    a { color: #7dd3fc; }
    .page-head { display: flex; justify-content: space-between; align-items: end; gap: 16px; margin-bottom: 18px; }
    .page-head h2 { margin: 0; font-size: 2rem; }
    .page-head p { margin: 6px 0 0; color: #9ca3af; }
    .card, .form-card { margin-bottom: 16px; padding: 18px; border: 1px solid #ffffff1f; border-radius: 16px; background: #ffffff0a; }
    .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 16px; }
    .field { display: grid; gap: 6px; margin-bottom: 14px; }
    .field.full { grid-column: 1 / -1; }
    .field label { font-weight: 700; font-size: .85rem; }
    .field input, .field select, .field textarea { padding: 9px 11px; border: 1px solid #ffffff2e; border-radius: 10px; background: #ffffff0f; color: inherit; font: inherit; }
    .check-row { display: flex; align-items: center; gap: 8px; margin: 6px 0 14px; }
    .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 15px; border: 1px solid #ffffff2e; border-radius: 99px; background: #ffffff14; color: inherit; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
    .btn.primary { background: #38bdf8; border-color: #38bdf8; color: #04121c; }
    .btn.danger { border-color: #f8717180; color: #fecaca; }
    .btn.small { padding: 5px 10px; font-size: .8rem; }
    .button-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    @media (max-width: 700px) { .form-grid { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <main>
    <p><a href="{{ url((string) config('event-themes.admin.home', '/')) }}">← Back to admin</a></p>
    @yield('content')
  </main>
  @stack('scripts')
</body>
</html>
