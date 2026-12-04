@php
  $navIconKey = str_contains($href, '#') ? substr($href, strrpos($href, '#') + 1) : trim((string) parse_url($href, PHP_URL_PATH), '/');
  $navIconPaths = [
    'services' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M3 13h18M10 13v2h4v-2"/>',
    'products' => '<path d="m12 3 9 5v8l-9 5-9-5V8l9-5zM3 8l9 5 9-5m-9 5v8M7.5 5.5l9 5"/>',
    'work' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM8 13h8m-8 3h5"/>',
    'technology' => '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 3v3m6-3v3M9 18v3m6-3v3M3 9h3m-3 6h3m12-6h3m-3 6h3m-11-5h4v4h-4z"/>',
    'testimonials' => '<path d="M20 11a7 7 0 0 1-7 7H8l-4 3v-5a7 7 0 0 1 5-12h4a7 7 0 0 1 7 7zM9 10h6m-6 3h4"/>',
    'about' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
    'insights' => '<path d="M6 3h9l4 4v14H6zM15 3v4h4M9 12h7m-7 4h5"/>',
    'contact' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
  ];
@endphp
@isset($navIconPaths[$navIconKey])
<svg class="nav-icon" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $navIconPaths[$navIconKey] !!}</svg>
@endisset
