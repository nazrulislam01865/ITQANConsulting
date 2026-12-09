{{--
  "← Back to Review": when an admin jumps from a translation page (e.g. a Review
  card's "Edit the English in …") to the page where the English is edited, a way
  back to exactly where they were stays on that page, also after saving there.
--}}
@php
  $returnFrom = (string) request()->query('from', '');
  $translationsUrl = url('/admin/translations');

  if (request()->routeIs('admin.translations.*')) {
      session()->forget('admin_return');
  } elseif ($returnFrom !== '' && str_starts_with($returnFrom, $translationsUrl)) {
      session()->put('admin_return', ['to' => $returnFrom, 'page' => request()->path()]);
  }

  $adminReturn = session('admin_return');
  $showReturn = is_array($adminReturn) && ($adminReturn['page'] ?? null) === request()->path();
  $returnName = $showReturn
      ? match (true) {
          str_contains($adminReturn['to'], '/admin/translations/review') => 'Review',
          str_contains($adminReturn['to'], '/admin/translations/all') => 'All translations',
          str_contains($adminReturn['to'], '/admin/translations/fields/') => 'the translation',
          default => 'Translations',
      }
      : null;
@endphp
@if($showReturn)
  <p class="tr-back admin-return"><a href="{{ $adminReturn['to'] }}">← Back to {{ $returnName }}</a></p>
@endif
