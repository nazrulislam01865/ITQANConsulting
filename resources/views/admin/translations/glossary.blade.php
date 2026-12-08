@extends('admin.layouts.app')

@section('title', 'Translation glossary')

@section('content')
<div class="page-head">
  <div>
    <h2>Glossary.</h2>
    <p>Words that are never translated: brand, product and people's names. The translator copies them exactly as written here, and a machine translation that changes one is turned down and tried again. Translations you write by hand are not checked, so you can still choose otherwise.</p>
  </div>
</div>

@include('admin.translations.partials.nav')

<form class="card gl-add" method="POST" action="{{ route('admin.translations.glossary.store') }}">
  @csrf
  <div class="field">
    <label for="gl-term">Word or name</label>
    <input id="gl-term" name="term" value="{{ old('term') }}" maxlength="100" required placeholder="For example Fleetman PLUS" autocomplete="off">
  </div>
  <div class="field">
    <label for="gl-note">Note <span class="muted">(optional)</span></label>
    <input id="gl-note" name="note" value="{{ old('note') }}" maxlength="255" placeholder="For example our product name" autocomplete="off">
  </div>
  <button class="btn primary" type="submit">Add to glossary</button>
  <p class="help gl-help">Write it exactly as it should appear, with the same capitals. It is found in the English whatever the capitals, but only as a whole word (“ERP” does not match “ERPNext”).</p>
</form>

@if($terms->count())
  <p class="tr-meta">{{ $terms->count() }} {{ \Illuminate\Support\Str::plural('word', $terms->count()) }}</p>
  <ul class="tr-rows" role="list">
    @foreach($terms as $term)
      @php
        $changed = $broken[$term->term] ?? collect();
      @endphp
      <li class="tr-row gl-row">
        <div>
          <p class="tr-kicker">Kept as written</p>
          <p class="gl-term" translate="no">{{ $term->term }}</p>
          @if($term->note)<p class="tr-meta">{{ $term->note }}</p>@endif
        </div>
        <div>
          <p class="tr-kicker">Published translations</p>
          @if($changed->isEmpty())
            <span class="tr-state tr-state-current">All keep it</span>
          @else
            <span class="tr-state tr-state-outdated">{{ $changed->count() }} {{ $changed->count() === 1 ? 'translation changes' : 'translations change' }} it</span>
            <ul class="gl-examples" role="list">
              @foreach($changed->take(3) as $translation)
                <li>
                  <a href="{{ route('admin.translations.show', $translation->source) }}">{{ $languages[$translation->locale]->name ?? $translation->locale }}: {{ \Illuminate\Support\Str::limit(strip_tags($translation->value), 70) }}</a>
                </li>
              @endforeach
              @if($changed->count() > 3)<li class="muted">and {{ $changed->count() - 3 }} more</li>@endif
            </ul>
          @endif
        </div>
        <div class="tr-row-side gl-actions">
          @if($changed->isNotEmpty())
            <form method="POST" action="{{ route('admin.translations.glossary.retranslate', $term) }}" onsubmit="return confirm(@js('Send ' . $changed->count() . ' ' . ($changed->count() === 1 ? 'text' : 'texts') . ' to the translator again? It costs a little; the new versions wait in Review for your approval.'))">
              @csrf
              <button class="btn small primary" type="submit">Translate again</button>
            </form>
          @endif
          <form method="POST" action="{{ route('admin.translations.glossary.destroy', $term) }}" onsubmit="return confirm(@js('Remove “' . $term->term . '” from the glossary? New translations may then translate it.'))">
            @csrf
            @method('DELETE')
            <button class="btn small danger" type="submit" aria-label="Remove {{ $term->term }}">Remove</button>
          </form>
        </div>
      </li>
    @endforeach
  </ul>
@else
  <div class="empty-list-card">The glossary is empty. Add names that must stay as they are.</div>
@endif
@endsection
