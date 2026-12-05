{{-- Menu link icon (Lucide, config/icons.php), picked from the link's #anchor or path. --}}
@php
  $navIconKey = str_contains($href, '#') ? substr($href, strrpos($href, '#') + 1) : trim((string) parse_url($href, PHP_URL_PATH), '/');
  $navIcons = [
    'services' => 'briefcase-business',
    'products' => 'package',
    'work' => 'folder-open',
    'technology' => 'cpu',
    'testimonials' => 'message-square-quote',
    'about' => 'info',
    'insights' => 'newspaper',
    'contact' => 'mail',
  ];
@endphp
@isset($navIcons[$navIconKey])
{{ \App\Support\Icon::svg($navIcons[$navIconKey], 15, 'nav-icon') }}
@endisset
