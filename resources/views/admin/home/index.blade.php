@extends('admin.layouts.app')

@section('title', 'Home Page')

@section('content')
<div class="page-head">
  <div>
    <h2>Home page sections.</h2>
    <p>These sections build the new home page, in this order. Edit text, buttons, links and images here; no code needed.</p>
  </div>
</div>

<div class="grid two">
  @foreach($landingSections as $section)
    @include('admin.home.partials.section-card', ['section' => $section])
  @endforeach
</div>

@if($oldSections->isNotEmpty())
  <div class="page-head admin-subhead">
    <div>
      <h2>Old design sections</h2>
      <p>These belong to the previous home page design and are not shown on the new home page. They are kept so nothing is lost.</p>
    </div>
  </div>
  <div class="grid two">
    @foreach($oldSections as $section)
      @include('admin.home.partials.section-card', ['section' => $section])
    @endforeach
  </div>
@endif
@endsection
