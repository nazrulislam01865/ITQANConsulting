@extends('admin.layouts.app')

@section('title', 'Translation memory')

@section('content')
@include('admin.translations.partials.back')
<div class="page-head">
  <div>
    <h2>Memory.</h2>
    <p>Every machine translation is saved here for good, so the same English is never paid for twice, even after a restart or a cleared cache. Switch off an entry that should not be reused; it is kept for the record.</p>
  </div>
</div>

@include('admin.translations.partials.nav')

<form class="tr-search" method="GET" action="{{ route('admin.translations.memory') }}" role="search">
  @if($contextGroup = \App\Http\Controllers\Admin\TranslationController::contextGroup())<input type="hidden" name="group" value="{{ $contextGroup }}">@endif
  <div class="field">
    <label for="tm-locale">Language</label>
    <select id="tm-locale" name="locale" onchange="this.form.requestSubmit()">
      <option value="">All</option>
      @foreach($languages as $language)
        <option value="{{ $language->code }}" @selected($locale === $language->code)>{{ $language->name }}</option>
      @endforeach
    </select>
  </div>
  <div class="field">
    <label for="tm-q">Search English or translation</label>
    <input id="tm-q" type="search" name="q" value="{{ $search }}">
  </div>
  <button class="btn" type="submit">Search</button>
</form>

@if($entries->count())
  <ul class="tr-rows" role="list">
    @foreach($entries as $entry)
      <li class="tr-row {{ $entry->reusable ? '' : 'is-off' }}">
        <div class="tr-row-english">
          <p class="tr-kicker">English · {{ str_replace('_', ' ', $entry->context_key) }}</p>
          <p class="tr-row-text">{{ \Illuminate\Support\Str::limit(strip_tags($entry->source_text), 180) }}</p>
        </div>
        <div class="tr-row-translation" lang="{{ $entry->target_locale }}">
          <p class="tr-kicker">{{ $languages->firstWhere('code', $entry->target_locale)?->name ?? $entry->target_locale }}</p>
          <p class="tr-row-text">{{ \Illuminate\Support\Str::limit(strip_tags($entry->value), 180) }}</p>
          <p class="tr-meta">{{ $entry->provider === 'fake' ? 'Demo text' : ucfirst($entry->provider) . ($entry->model ? ' · ' . $entry->model : '') }} · reused {{ $entry->hit_count }} {{ \Illuminate\Support\Str::plural('time', $entry->hit_count) }} · {{ $entry->created_at?->format('d M Y') }}</p>
        </div>
        <div class="tr-row-side">
          <span class="tr-state {{ $entry->reusable ? 'tr-state-current' : 'tr-state-missing' }}">{{ $entry->reusable ? 'Reused' : 'Not reused' }}</span>
          <form method="POST" action="{{ route('admin.translations.memory.toggle', $entry) }}">
            @csrf
            @method('PATCH')
            <button class="btn small" type="submit">{{ $entry->reusable ? 'Stop reusing' : 'Allow reuse' }}</button>
          </form>
        </div>
      </li>
    @endforeach
  </ul>
@else
  <div class="empty-list-card">No saved translations{{ $search !== '' ? ' for “' . $search . '”' : ' yet' }}.</div>
@endif

@if($entries->hasPages())
  {{ $entries->links('admin.partials.pagination') }}
@endif
@endsection
