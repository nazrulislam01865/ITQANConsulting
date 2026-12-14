<picture>
  @if($mobile)
    <source media="(max-width: 700px)" srcset="{{ $mobile }}" width="{{ (int) ($mobileSize['width'] ?? 900) }}" height="{{ (int) ($mobileSize['height'] ?? 600) }}">
  @endif
  <img src="{{ $desktop }}" alt="{{ $link === '' ? $event->name : '' }}" width="{{ (int) ($size['width'] ?? 1920) }}" height="{{ (int) ($size['height'] ?? 480) }}" decoding="async">
</picture>
