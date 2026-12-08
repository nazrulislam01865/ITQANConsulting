@extends('admin.layouts.app')

@section('title', $section->admin_title)

@section('content')
<div class="page-head">
  <div>
    <h2>{{ $section->admin_title }}</h2>
    <p>Edit the words, links and images of this home page section. Items below it can be added, edited and dragged into order.</p>
  </div>
  <div class="button-row">
    @if(! empty($definition['anchor']))
      <a class="btn" href="{{ route('home') }}#{{ $definition['anchor'] }}" target="_blank" rel="noopener">View on the website ↗</a>
    @endif
    <a class="btn" href="{{ route('admin.translations.list', ['group' => $section->section_key]) }}">Translations</a>
    <a class="btn" href="{{ route('admin.home.index') }}">All sections</a>
  </div>
</div>

<form class="form-card" method="POST" action="{{ route('admin.home.sections.update', $section) }}" enctype="multipart/form-data">
  @csrf
  @method('PUT')
  @include('admin.home.landing.section-fields', ['section' => $section, 'definition' => $definition])
  <div class="button-row"><button class="btn primary" type="submit">Save section</button></div>
</form>

@include('admin.home.landing.items', ['section' => $section, 'definition' => $definition])
@endsection
