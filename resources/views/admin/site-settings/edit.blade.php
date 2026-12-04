@extends('admin.layouts.app')

@section('title', 'Site Settings, Logo & Favicon')

@section('content')
@php
  $favicon = \App\Support\Favicon::current();
@endphp

<div class="page-head">
  <div>
    <h2>Brand, logo, favicon, and global content.</h2>
    <p>Upload the frontend logo, browser tab favicon, and update global text used by the frontend header and footer.</p>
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
        'uploadedUrl' => $favicon ? asset($favicon['path']) . '?v=' . $favicon['version'] : null,
        'currentBadge' => 'Current',
        'types' => ['ico', 'png', 'webp', 'jpg', 'jpeg'],
        'typeSentence' => 'an ICO, PNG, WEBP or JPG file',
        'maxKb' => 1024,
        'previewClass' => 'is-logo',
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
      <label for="primary_cta_text">Header CTA text</label>
      <input id="primary_cta_text" name="primary_cta_text" value="{{ old('primary_cta_text', $settings->primary_cta_text ?? 'Book a Consultation') }}">
    </div>
    <div class="field">
      <label for="primary_cta_route">Header CTA route</label>
      <select id="primary_cta_route" name="primary_cta_route">
        @foreach($routes as $route)
          <option value="{{ $route }}" @selected(old('primary_cta_route', $settings->primary_cta_route ?? 'contact') === $route)>{{ $route }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="footer_bottom_left">Footer bottom left</label>
      <input id="footer_bottom_left" name="footer_bottom_left" value="{{ old('footer_bottom_left', $settings->footer_bottom_left ?? 'Consulting | Software Development | ERP | Project Management | Business Automation | Training') }}">
    </div>
    <div class="field">
      <label for="copyright">Copyright</label>
      <input id="copyright" name="copyright" value="{{ old('copyright', $settings->copyright ?? '© 2026 ITQAN Consulting.') }}">
    </div>
  </div>
  <div class="button-row"><button class="btn primary" type="submit">Save Site Settings</button></div>
</form>
@endsection
