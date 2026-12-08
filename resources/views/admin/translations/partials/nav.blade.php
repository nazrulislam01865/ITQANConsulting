@php
  $pendingTotal = \App\Models\TranslationSuggestion::query()->pending()->whereHas('source', fn ($q) => $q->where('active', true))->count();
  $tabs = [
    ['route' => 'admin.translations.index', 'label' => 'Overview', 'active' => request()->routeIs('admin.translations.index')],
    ['route' => 'admin.translations.review', 'label' => 'Review', 'count' => $pendingTotal, 'active' => request()->routeIs('admin.translations.review')],
    ['route' => 'admin.translations.list', 'label' => 'All translations', 'active' => request()->routeIs('admin.translations.list', 'admin.translations.show')],
    ['route' => 'admin.translations.memory', 'label' => 'Memory', 'active' => request()->routeIs('admin.translations.memory')],
  ];
@endphp
<nav class="tr-tabs" aria-label="Translation pages">
  @foreach($tabs as $tab)
    <a href="{{ route($tab['route']) }}" class="{{ $tab['active'] ? 'active' : '' }}" @if($tab['active']) aria-current="page" @endif>
      {{ $tab['label'] }}
      @if(($tab['count'] ?? 0) > 0)<span class="nav-count" aria-label="{{ $tab['count'] }} waiting">{{ $tab['count'] }}</span>@endif
    </a>
  @endforeach
</nav>
