@extends('frontend.layouts.site')

@section('title', ($site['name'] ?? 'ITQAN Consulting') . ' | ' . app(\App\Services\Translation\TranslationResolver::class)->pageText('general.page_title'))

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/site/home.css') }}?v={{ config('landing.asset_version') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/site/insight-cards.css') }}?v={{ config('landing.asset_version') }}">
@endpush

@section('content')
  @foreach($sections as $name => $section)
    @includeIf('frontend.home.sections.' . $name, ['section' => $section])
  @endforeach
@endsection
