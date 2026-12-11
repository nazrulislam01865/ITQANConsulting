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
      {{-- The banner (2:1) when there is one; otherwise the card image (8:5), each at its own shape: never cropped or stretched. --}}
      @php($picture = $insight->storyPageImage())
      @if($picture['url'])
        <img class="{{ $picture['is_banner'] ? 'article-banner' : 'article-image' }}" src="{{ $picture['url'] }}" alt="">
      @endif

      <div class="article-text">
        {!! $insight->bodyHtml(fn (string $text) => \Itqan\TranslationEngine\Support\LocalDigits::apply($text, app()->getLocale())) !!}
      </div>

      <a class="button blue" href="{{ \App\Support\SiteLocale::insightsUrl() }}">@ui('insights.more') {{ \App\Support\Icon::svg('arrow-up-right', 16) }}</a>
    </div>
  </article>
@endsection
