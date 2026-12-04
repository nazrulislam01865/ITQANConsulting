{{-- Browser and home screen icons: the Site Settings upload, or the shipped ITQAN icons in public/icons. --}}
@forelse(\App\Support\Favicon::links() as $icon)
  <link rel="{{ $icon['rel'] }}" href="{{ $icon['href'] }}"@isset($icon['type']) type="{{ $icon['type'] }}"@endisset @isset($icon['sizes']) sizes="{{ $icon['sizes'] }}"@endisset>
@empty
  {{-- No icon at all: stop browsers from requesting /favicon.ico. --}}
  <link rel="icon" href="data:,">
@endforelse
