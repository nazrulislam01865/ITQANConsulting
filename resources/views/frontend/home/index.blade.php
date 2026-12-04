@extends('frontend.layouts.site')

@section('title', ($site['name'] ?? 'ITQAN Consulting') . ' | Make work clearer')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/site/home.css') }}?v={{ config('landing.asset_version') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/site/insight-cards.css') }}?v={{ config('landing.asset_version') }}">
@endpush

@section('content')
  {{-- Sections show in the order set in /admin (Home Page). Hidden sections are skipped. --}}
  @foreach($sections as $name => $section)
    @includeIf('frontend.home.sections.' . $name, ['section' => $section])
  @endforeach
@endsection
