@php
  $socialIconPaths = \App\Support\SocialIcon::PATHS;

  $renderSocialSvg = static function (string $key, string $label) use ($socialIconPaths): string {
      $normalizedKey = strtolower(trim($key));
      $normalizedKey = str_replace([' ', '-', '.', '/'], '_', $normalizedKey);
      $path = $socialIconPaths[$normalizedKey] ?? '<circle cx="12" cy="12" r="7"/>';

      // social-icon-<platform> gives the icon its brand colour (base.css).
      return '<svg class="social-inline-icon social-icon social-icon-'.e(\App\Support\SocialIcon::key($key)).'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="'.e($label).'">'.$path.'</svg>';
  };
@endphp

@isset($includeEmail)
  @if($includeEmail && filled($site['email'] ?? null))
    <a class="social-link" href="mailto:{{ $site['email'] }}" aria-label="Email {{ $site['name'] }}">
      {!! $renderSocialSvg('email', 'Email') !!}
    </a>
  @endif
@endisset

@foreach($socialLinks as $social)
  {{-- A link still set to # in admin has no real page yet, so it is not shown. --}}
  @continue(in_array(trim((string) ($social['url'] ?? '')), ['', '#'], true))
  @php
    $href = $social['url'] ?? '#';
    $isExternal = \Illuminate\Support\Str::startsWith($href, ['http://', 'https://']);
    $iconUrl = $social['icon_url'] ?? null;
    $iconSource = $social['icon_source'] ?? '';
    $platform = $social['platform'] ?? '';
    $label = $social['label'] ?? ($platform ?: 'Social link');
    $shouldUseInlineSvg = $iconSource === 'Platform fallback' || \Illuminate\Support\Str::startsWith((string) $iconUrl, 'data:image/svg');
  @endphp
  <a class="social-link" href="{{ $href }}" aria-label="{{ $label }}" @if($isExternal) target="_blank" rel="noopener" @endif>
    @if($iconUrl && ! $shouldUseInlineSvg)
      <img src="{{ $iconUrl }}" alt="" loading="lazy" decoding="async" width="18" height="18">
    @else
      {!! $renderSocialSvg((string) $platform, (string) $label) !!}
    @endif
  </a>
@endforeach
