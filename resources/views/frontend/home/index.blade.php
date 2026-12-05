@extends('frontend.layouts.site')

@section('title', ($site['name'] ?? 'ITQAN Consulting') . ' | Make work clearer')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/site/home.css') }}?v={{ config('landing.asset_version') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/site/insight-cards.css') }}?v={{ config('landing.asset_version') }}">
@endpush

@section('content')
  {{-- Sections show in the order set in /admin (Home Page). Hidden sections are skipped.
       The Insights button (text and link from the Insights section in /admin) sits
       just above Contact instead of under the insight cards. --}}
  @php($insights = $sections['insights'] ?? null)
  @php($showInsightsButton = $insights && !empty($insights['button']) && ($insights['stories'] ?? collect())->isNotEmpty())
  @foreach($sections as $name => $section)
    @if($name === 'contact' && $showInsightsButton)
      @include('frontend.home.sections.insights-button', ['section' => $insights])
      @php($showInsightsButton = false)
    @endif
    @includeIf('frontend.home.sections.' . $name, ['section' => $section])
  @endforeach
@endsection
