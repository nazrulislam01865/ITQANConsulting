{{--
  Error pages (404, 403, 419, 429, 500, 503) in the site design, with the
  normal header and footer. The layout data comes from the composer in
  AppServiceProvider, which falls back to config/itqan.php if the database
  cannot be read. Expects $code, $heading, $text; optional $retry.
--}}
@extends('frontend.layouts.site')

@section('title', $heading . ' | ' . ($site['name'] ?? 'ITQAN Consulting'))

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/site/errors.css') }}?v={{ config('landing.asset_version') }}">
  <meta name="robots" content="noindex">
@endpush

@section('content')
  <section class="error-page">
    <div class="wrap">
      <p class="eyebrow"><i></i>ERROR {{ $code }}</p>
      <h1>{{ $heading }}</h1>
      <p class="error-text">{{ $text }}</p>
      <div class="error-actions">
        @if(! empty($retry))
          <a class="button blue" href="{{ url()->current() }}">Try again <span aria-hidden="true">↻</span></a>
        @endif
        <a class="button {{ empty($retry) ? 'blue' : 'outline' }}" href="{{ url('/') }}">Go to the home page <span aria-hidden="true">↗</span></a>
        <a class="button outline" href="{{ url('/') }}#contact">Contact us</a>
      </div>
    </div>
  </section>
@endsection
