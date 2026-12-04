@extends('admin.layouts.app')

@section('title', 'Home Page')

@section('content')
<div class="page-head">
  <div>
    <h2>Home page sections.</h2>
    <p>The website is one long home page built from these sections, in this order. Edit text, buttons, links, images and items here.</p>
  </div>
  <a class="btn" href="{{ route('home') }}" target="_blank" rel="noopener">View website ↗</a>
</div>

@if($sections->isEmpty())
  <div class="empty-list-card">No home page sections yet. Run the database seeder to create them.</div>
@else
  <div class="grid two">
    @foreach($sections as $section)
      @include('admin.home.partials.section-card', ['section' => $section])
    @endforeach
  </div>
@endif
@endsection
