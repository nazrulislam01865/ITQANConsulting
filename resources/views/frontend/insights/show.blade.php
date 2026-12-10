@extends('frontend.layouts.site')

@section('title', $insight->title . ' | ' . ($site['name'] ?? 'ITQAN Consulting'))
@section('description', $insight->excerpt ?? '')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/site/insight-cards.css') }}?v={{ config('landing.asset_version') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/site/insights.css') }}?v={{ config('landing.asset_version') }}">
@endpush

@section('content')
  <section class="trends-intro article-intro">
    <div class="wrap">
      <a class="breadcrumb" href="{{ \App\Support\SiteLocale::insightsUrl() }}">{{ \App\Support\Icon::svg('arrow-left', 16) }} @ui('insights.all_stories')</a>
      @include('frontend.insights.partials.meta', ['insight' => $insight])
      <h1>{{ $insight->title }}</h1>
      @if($insight->excerpt)
        <p>{{ $insight->excerpt }}</p>
      @endif
    </div>
  </section>

  <article class="paper article-body">
    <div class="wrap">
      @if($insight->imageUrl())
        <img src="{{ $insight->imageUrl() }}" alt="">
      @endif

      @foreach($insight->bodyBlocks() as $block)
        @if($block['type'] === 'heading')
          <h2>{{ \Itqan\TranslationEngine\Support\LocalDigits::apply($block['text'], app()->getLocale()) }}</h2>
        @else
          <p>{{ \Itqan\TranslationEngine\Support\LocalDigits::apply($block['text'], app()->getLocale()) }}</p>
        @endif
      @endforeach

      <a class="button blue" href="{{ \App\Support\SiteLocale::insightsUrl() }}">@ui('insights.more') {{ \App\Support\Icon::svg('arrow-up-right', 16) }}</a>
    </div>
  </article>
@endsection
