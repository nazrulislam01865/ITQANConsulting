@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="page-head">
  <div>
    <h2>Website control center.</h2>
    <p>Edit the home page, publish insights, answer messages and keep the brand, menus and links up to date.</p>
  </div>
  <a class="btn" href="{{ route('home') }}" target="_blank" rel="noopener">View website ↗</a>
</div>

@php
  $apiProblems = app(\App\Services\Integrations\TranslatorStatus::class)->counts();
@endphp
@if($apiProblems['critical'] + $apiProblems['failed'] > 0)
  {{-- API problems must never go unnoticed (API standard item 6) --}}
  <a class="api-notice is-critical api-dashboard-notice" href="{{ route('admin.translations.translator') }}" role="alert">
    <span class="api-notice-level">Needs attention</span>
    <div>
      @php
        $apiParts = array_filter([
          $apiProblems['critical'] > 0 ? $apiProblems['critical'] . ' serious ' . \Illuminate\Support\Str::plural('problem', $apiProblems['critical']) : null,
          $apiProblems['failed'] > 0 ? $apiProblems['failed'] . ' failed ' . \Illuminate\Support\Str::plural('translation', $apiProblems['failed']) : null,
        ]);
      @endphp
      <strong>Translator:</strong> {{ implode(' · ', $apiParts) }}. Open the notice board →
    </div>
  </a>
@endif

<h3 class="dashboard-group">Content</h3>
<div class="grid three">
  <a class="card dashboard-card" href="{{ route('admin.home.index') }}">
    <div class="metric">{{ $homeSections }}</div>
    <h3>Home page sections</h3>
    <p>{{ $shownHomeSections }} shown on the website. Edit text, images and items, and drag items into order.</p>
  </a>
  <a class="card dashboard-card" href="{{ route('admin.insights.index') }}">
    <div class="metric">{{ $insights }}</div>
    <h3>Insights stories</h3>
    <p>{{ $visibleInsights }} visible on the Insights page.</p>
  </a>
  <a class="card dashboard-card" href="{{ route('admin.contact-submissions.index') }}">
    <div class="metric">{{ $messages }}</div>
    <h3>Contact messages</h3>
    <p>{{ $unreadMessages }} unread from the enquiry form.</p>
  </a>
</div>

<h3 class="dashboard-group">Site</h3>
<div class="grid three">
  <a class="card dashboard-card" href="{{ route('admin.site-settings.edit') }}">
    <h3>Site settings &amp; logo</h3>
    <p>Name, tagline, contact details, logo, favicon and the pronunciation clip.</p>
  </a>
  <a class="card dashboard-card" href="{{ route('admin.header-menu.index') }}">
    <div class="metric">{{ $headerMenuItems }}</div>
    <h3>Header menu</h3>
    <p>Links shown in the top navigation.</p>
  </a>
  <a class="card dashboard-card" href="{{ route('admin.footer-menu.index') }}">
    <div class="metric">{{ $footerMenuItems }}</div>
    <h3>Footer menu</h3>
    <p>Link groups shown in the footer.</p>
  </a>
  <a class="card dashboard-card" href="{{ route('admin.social-links.index') }}">
    <div class="metric">{{ $socialLinks }}</div>
    <h3>Social links</h3>
    <p>Profiles shown in the footer.</p>
  </a>
</div>

<h3 class="dashboard-group">Other tools</h3>
<div class="grid three">
  <a class="card dashboard-card" href="{{ route('admin.map.dashboard') }}">
    <div class="metric">{{ $guestMapPlaces }}</div>
    <h3>Resort guest map</h3>
    <p>{{ $guestMapPaths }} saved path connection(s). Manage places, vertices, pathways and the illustrated map.</p>
  </a>
</div>
@endsection
