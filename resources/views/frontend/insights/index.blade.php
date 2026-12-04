@extends('frontend.layouts.site')

@section('title', 'Insights | ' . ($site['name'] ?? 'ITQAN Consulting'))
@section('description', 'Practical articles and lessons from our work in software delivery, AI, and business operations.')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/site/insights.css') }}?v={{ config('landing.asset_version') }}">
@endpush

@section('content')
  <section class="trends-intro">
    <div class="wrap">
      <p class="eyebrow"><i></i>{{ strtoupper($site['name'] ?? 'ITQAN Consulting') }}</p>
      <h1>Insights</h1>
      <p>Practical articles and lessons from our work in software delivery, AI, and business operations.</p>

      @if($featured)
        <article class="trends-feature">
          <div>
            <p class="eyebrow">FEATURED STORY</p>
            @include('frontend.insights.partials.meta', ['insight' => $featured])
            <h2>{{ $featured->title }}</h2>
            <p>{{ $featured->excerpt }}</p>
            <a class="button blue" href="{{ route('insights.show', $featured) }}">Read the story <span aria-hidden="true">↗</span></a>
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
      <h2>Browse stories</h2>

      @if($insights->isEmpty())
        <p class="trends-empty">No stories yet. Please check back soon.</p>
      @else
        <div class="trends-tools">
          <div role="group" aria-label="Filter by category">
            <button type="button" aria-pressed="true" data-insight-filter="all">All</button>
            @foreach($categories as $category)
              <button type="button" aria-pressed="false" data-insight-filter="{{ $category }}">{{ $category }}</button>
            @endforeach
          </div>
          <label>Search stories
            <input type="search" data-insight-search placeholder="Type a word">
          </label>
        </div>

        <p class="trends-results" aria-live="polite" data-insight-count data-singular="story" data-plural="stories">{{ $insights->count() }} {{ \Illuminate\Support\Str::plural('story', $insights->count()) }}</p>

        <div class="trends-grid">
          @foreach($insights as $insight)
            <article class="trends-card" data-category="{{ $insight->category }}" data-search="{{ strtolower($insight->title . ' ' . $insight->topic . ' ' . $insight->excerpt) }}">
              <a class="trends-card-media" href="{{ route('insights.show', $insight) }}" aria-label="{{ $insight->title }}">
                @if($insight->imageUrl())
                  <img src="{{ $insight->imageUrl() }}" alt="" loading="lazy">
                @endif
              </a>
              <div>
                @include('frontend.insights.partials.meta', ['insight' => $insight])
                <h3><a href="{{ route('insights.show', $insight) }}">{{ $insight->title }}</a></h3>
                <p>{{ $insight->excerpt }}</p>
              </div>
            </article>
          @endforeach
        </div>
      @endif
    </div>
  </section>
@endsection
