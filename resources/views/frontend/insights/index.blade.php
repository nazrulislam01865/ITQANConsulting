@extends('frontend.layouts.site')

@php
  $t = app(\Itqan\TranslationEngine\TranslationResolver::class);
@endphp

@section('title', $t->pageText('insights.title') . ' | ' . ($site['name'] ?? 'ITQAN Consulting'))
@section('description', $t->pageText('insights.lead'))

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/site/insight-cards.css') }}?v={{ config('landing.asset_version') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/site/insights.css') }}?v={{ config('landing.asset_version') }}">
@endpush

@section('content')
  <section class="trends-intro">
    <div class="wrap">
      <p class="eyebrow"><i></i>{{ strtoupper($site['name'] ?? 'ITQAN Consulting') }}</p>
      <h1>@ui('insights.title')</h1>
      <p>@ui('insights.lead')</p>

      @if($featured)
        <article class="trends-feature">
          <div>
            <p class="eyebrow">@ui('insights.featured')</p>
            @include('frontend.insights.partials.meta', ['insight' => $featured])
            <h2>{{ $featured->title }}</h2>
            <p>{{ $featured->excerpt }}</p>
            <a class="button blue" href="{{ \App\Support\SiteLocale::insightUrl($featured) }}">@ui('insights.read_story') {{ \App\Support\Icon::svg('arrow-up-right', 16) }}</a>
          </div>
          <div class="trends-feature-media">
            @if($featured->imageUrl())
              <img src="{{ $featured->imageUrl() }}" alt="" fetchpriority="high">
            @endif
          </div>
        </article>
      @endif
    </div>
  </section>

  <section class="paper trends-feed" data-insights>
    <div class="wrap">
      <h2>@ui('insights.browse')</h2>

      @if($insights->isEmpty())
        <p class="trends-empty">@ui('insights.empty')</p>
      @else
        <div class="trends-tools">
          <div role="group" aria-label="@ui('insights.filter')">
            <button type="button" aria-pressed="true" data-insight-filter="all">@ui('insights.all')</button>
            @foreach($categories as $category)
              {{-- The filter value stays English; only the button text is translated --}}
              <button type="button" aria-pressed="false" data-insight-filter="{{ $category }}">{{ $t->pageText('insights.' . strtolower($category)) }}</button>
            @endforeach
          </div>
          <label>@ui('insights.search')
            <input type="search" data-insight-search placeholder="@ui('insights.search_hint')">
          </label>
        </div>

        <p class="trends-results" aria-live="polite" data-insight-count data-singular="@ui('insights.story')" data-plural="@ui('insights.stories')">{{ \Itqan\TranslationEngine\Support\LocalDigits::apply((string) $insights->count(), app()->getLocale()) }} {{ $insights->count() === 1 ? $t->pageText('insights.story') : $t->pageText('insights.stories') }}</p>

        <div class="trends-grid">
          @foreach($insights as $insight)
            @include('frontend.insights.partials.card', ['insight' => $insight])
          @endforeach
        </div>
      @endif
    </div>
  </section>
@endsection
