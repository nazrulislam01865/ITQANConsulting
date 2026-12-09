@php
  $pendingTotal = \App\Models\TranslationSuggestion::query()->pending()->whereHas('source', fn ($q) => $q->where('active', true))->count();
  $problemCounts = app(\App\Services\Integrations\TranslatorStatus::class)->counts();
  $problemTotal = $problemCounts['critical'] + $problemCounts['failed'];
  $tabs = [
    ['route' => 'admin.translations.index', 'label' => 'Overview', 'active' => request()->routeIs('admin.translations.index')],
    ['route' => 'admin.translations.review', 'label' => 'Review', 'count' => $pendingTotal, 'active' => request()->routeIs('admin.translations.review')],
    ['route' => 'admin.translations.list', 'label' => 'All translations', 'active' => request()->routeIs('admin.translations.list', 'admin.translations.show')],
    ['route' => 'admin.translations.glossary', 'label' => 'Glossary', 'active' => request()->routeIs('admin.translations.glossary')],
    ['route' => 'admin.translations.memory', 'label' => 'Memory', 'active' => request()->routeIs('admin.translations.memory')],
    ['route' => 'admin.translations.translator', 'label' => 'Translator', 'count' => $problemTotal, 'countLabel' => 'problems', 'active' => request()->routeIs('admin.translations.translator')],
  ];
@endphp
@php
  // The section the admin came from and the chosen language go with every tab,
  // so "Back to …" and the left menu stay the same while moving between tabs.
  $contextGroup = \App\Http\Controllers\Admin\TranslationController::contextGroup();
  $tabQuery = array_filter([
    'group' => $contextGroup,
    'locale' => in_array(request()->query('locale'), ['bn', 'zh-CN'], true) ? request()->query('locale') : null,
  ]);
@endphp
<nav class="tr-tabs" aria-label="Translation pages">
  @foreach($tabs as $tab)
    <a href="{{ route($tab['route'], $tab['route'] === 'admin.translations.index' ? array_diff_key($tabQuery, ['locale' => 1]) : $tabQuery) }}"class="{{ $tab['active'] ? 'active' : '' }}" @if($tab['active']) aria-current="page" @endif>
      {{ $tab['label'] }}
      @if(($tab['count'] ?? 0) > 0)<span class="nav-count" aria-label="{{ $tab['count'] }} {{ $tab['countLabel'] ?? 'waiting' }}">{{ $tab['count'] }}</span>@endif
    </a>
  @endforeach
</nav>
@include('admin.translations.partials.swap')
