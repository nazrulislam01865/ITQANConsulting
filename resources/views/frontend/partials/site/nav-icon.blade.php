{{-- Menu link icon (Lucide, config/icons.php), picked from the link's #anchor or path.
     A link to another website gets a box (product site) or a globe. --}}
@php
  $navIcons = [
    'services' => 'house',
    'products' => 'package',
    'work' => 'folder-open',
    'technology' => 'cpu',
    'testimonials' => 'message-square-quote',
    'about' => 'info',
    'insights' => 'newspaper',
    'contact' => 'mail',
  ];
  if (str_starts_with($href, 'http') && ! str_starts_with($href, url('/'))) {
      $navIconName = str_contains(strtolower($href), 'pmwaypoint') ? 'package' : 'globe';
  } else {
      $navIconKey = str_contains($href, '#') ? substr($href, strrpos($href, '#') + 1) : basename(trim((string) parse_url($href, PHP_URL_PATH), '/')); // bn/insights → insights
      $navIconName = $navIcons[$navIconKey] ?? null;
  }
@endphp
@if($navIconName)
{{ \App\Support\Icon::svg($navIconName, 16, 'nav-icon') }}
@endif
