@extends('admin.layouts.app')

@section('title', 'Site settings & logo')

@section('content')
@php
  $favicon = \App\Support\Favicon::current();
@endphp

<div class="page-head">
  <div>
    <h2>Site settings &amp; logo.</h2>
    <p>The name, logo, favicon, pronunciation clip, contact details and header button used across the website.</p>
  </div>
  <div class="button-row">
    <a class="btn" href="{{ route('translation-engine.list', ['group' => 'site_settings']) }}">Translations</a>
  </div>
</div>

<form class="form-card" method="POST" action="{{ route('admin.site-settings.update') }}" enctype="multipart/form-data">
  @csrf
  @method('PUT')
  <div class="form-grid">
    <div class="field">
      <label for="site_name">Site name</label>
      <input id="site_name" name="site_name" value="{{ old('site_name', $settings->site_name ?? 'ITQAN Consulting') }}" required>
    </div>
    <div class="field">
      <label for="mark_text">Fallback mark text</label>
      <input id="mark_text" name="mark_text" value="{{ old('mark_text', $settings->mark_text ?? 'IC') }}" maxlength="10">
      <div class="help">Used only when no logo image is uploaded.</div>
    </div>
    <div class="field">
      @include('admin.partials.media-field', [
        'id' => 'logo',
        'label' => 'Logo image',
        'name' => 'logo image',
        'input' => 'logo',
        'errorKey' => 'logo',
        'removeInput' => 'remove_logo',
        'uploadedUrl' => $settings?->logoUrl(),
        'missing' => ! empty($settings?->logo_path) && ! $settings?->logoUrl(),
        'defaultUrl' => \App\Models\SiteSetting::defaultLogoUrl(),
        'previewClass' => 'is-logo',
        'recommended' => '568 × 168 px · wide logo, about 10:3',
        'help' => 'transparent PNG or WEBP works best',
      ])
    </div>
    <div class="field">
      @include('admin.partials.media-field', [
        'id' => 'favicon',
        'label' => 'Browser favicon',
        'name' => 'favicon',
        'input' => 'favicon',
        'errorKey' => 'favicon',
        'removeInput' => 'remove_favicon',
        'uploadedUrl' => $favicon ? asset($favicon['path']) . '?v=' . $favicon['version'] : null,
        'defaultUrl' => \App\Support\Favicon::defaultUrl(),
        'types' => ['ico', 'png', 'webp', 'jpg', 'jpeg'],
        'typeSentence' => 'an ICO, PNG, WEBP or JPG file',
        'maxKb' => 1024,
        'previewClass' => 'is-logo',
        'recommended' => '512 × 512 px · ratio 1:1 (square)',
        'help' => 'the icon in browser tabs',
      ])
    </div>
    <div class="field">
      @include('admin.partials.media-field', [
        'id' => 'pronunciation_audio',
        'label' => 'Pronunciation audio',
        'name' => 'pronunciation audio',
        'input' => 'pronunciation_audio',
        'errorKey' => 'pronunciation_audio',
        'removeInput' => 'remove_pronunciation_audio',
        'kind' => 'audio',
        'uploadedUrl' => $settings?->pronunciationAudioUrl(),
        'missing' => ! empty($settings?->pronunciation_audio_path) && ! $settings?->pronunciationAudioUrl(),
        'defaultUrl' => \App\Models\SiteSetting::defaultPronunciationAudioUrl(),
        'help' => 'plays from the round button next to the logo',
      ])
    </div>
    <div class="field">
      <label for="tagline">Tagline</label>
      <input id="tagline" name="tagline" value="{{ old('tagline', $settings->tagline ?? 'Sincere Services. Lasting Results.') }}">
    </div>
    <div class="field">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" value="{{ old('email', $settings->email ?? 'hello@itqanconsulting.com') }}">
    </div>
    <div class="field">
      <label for="address">Address</label>
      <input id="address" name="address" value="{{ old('address', $settings->address ?? 'Dhaka, Bangladesh') }}">
    </div>
    <div class="field full">
      <label for="description">Footer description</label>
      <textarea id="description" name="description">{{ old('description', $settings->description ?? 'Practical consulting, technology, and delivery support for businesses in Bangladesh and beyond.') }}</textarea>
    </div>
    <div class="field">
      <label for="primary_cta_text">Header button text</label>
      <input id="primary_cta_text" name="primary_cta_text" value="{{ old('primary_cta_text', $settings->primary_cta_text ?? 'Book a Consultation') }}">
    </div>
    <div class="field">
      <label for="primary_cta_route">Header button goes to</label>
      <select id="primary_cta_route" name="primary_cta_route">
        @foreach($ctaTargets as $route => $targetLabel)
          <option value="{{ $route }}" @selected(old('primary_cta_route', $settings->primary_cta_route ?? 'contact') === $route)>{{ $targetLabel }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="copyright">Copyright</label>
      <input id="copyright" name="copyright" value="{{ old('copyright', $settings->copyright ?? '© 2026 ITQAN Consulting.') }}">
    </div>
  </div>
  <div class="button-row"><button class="btn primary" type="submit">Save settings</button></div>
</form>
@endsection
