@extends('admin.layouts.app')

@section('title', $insight->exists ? 'Edit story' : 'Add story')

@section('content')
<div class="page-head">
  <div>
    <h2>{{ $insight->exists ? 'Edit story' : 'Add story' }}</h2>
    @if($insight->exists)
      <p><a href="{{ route('insights.show', $insight) }}" target="_blank" rel="noopener">View on the website ↗</a></p>
    @endif
  </div>
  <a class="btn" href="{{ route('admin.insights.index') }}">Back to stories</a>
</div>

<form class="form-card" method="POST" enctype="multipart/form-data"
      action="{{ $insight->exists ? route('admin.insights.update', $insight) : route('admin.insights.store') }}">
  @csrf
  @if($insight->exists) @method('PUT') @endif

  <div class="form-grid">
    <div class="field full"><label>Title</label><input name="title" value="{{ old('title', $insight->title) }}" required maxlength="200"></div>
    <div class="field"><label>Web address (slug)</label><input name="slug" value="{{ old('slug', $insight->slug) }}" maxlength="200" placeholder="Made from the title if empty"></div>
    <div class="field">
      <label>Category</label>
      <select name="category">
        @foreach($categories as $category)
          <option value="{{ $category }}" @selected(old('category', $insight->category) === $category)>{{ $category }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label>Topic</label><input name="topic" value="{{ old('topic', $insight->topic) }}" maxlength="120" placeholder="AI & automation"></div>
    <div class="field"><label>Reading time (minutes)</label><input type="number" min="1" max="120" name="reading_minutes" value="{{ old('reading_minutes', $insight->reading_minutes) }}"></div>
    <div class="field"><label>Published date</label><input type="date" name="published_on" value="{{ old('published_on', $insight->published_on?->format('Y-m-d')) }}"></div>
    <div class="field full"><label>Short summary</label><textarea name="excerpt" rows="3">{{ old('excerpt', $insight->excerpt) }}</textarea></div>
    <div class="field full">
      <label for="story-body">Story text</label>
      {{-- With JavaScript this becomes the rich text editor (assets/js/admin-story-editor.js). Without it, it stays a plain box:
           a line starting with "## " is a heading, "- " a bullet, "1. " a numbered item, "> " a quote. --}}
      <textarea id="story-body" name="body" rows="14" data-story-editor
                data-html="{{ \App\Support\StoryText::toHtml(old('body', $insight->body)) }}">{{ old('body', $insight->body) }}</textarea>
      @error('body')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="field full">
      @include('admin.partials.media-field', [
        'id' => 'insight-image',
        'label' => 'Featured / card image',
        'name' => 'card image',
        'input' => 'image',
        'errorKey' => 'image',
        'removeInput' => 'remove_image',
        'uploadedUrl' => $insight->uploadedImageUrl() ?? $insight->defaultImageUrl(),
        'placeholderUrl' => \App\Support\MediaUrl::placeholder(),
        'recommended' => '1600 × 1000 px · ratio 8:5',
        'ratio' => '1600:1000',
        'ratioLabel' => '1600 × 1000 px (ratio 8:5)',
        'help' => 'Shown on the story cards and in the featured story. Every card uses this same shape.',
      ])
    </div>
    <div class="field full">
      @include('admin.partials.media-field', [
        'id' => 'insight-banner',
        'label' => 'Banner image (story page)',
        'name' => 'banner image',
        'input' => 'banner_image',
        'errorKey' => 'banner_image',
        'removeInput' => 'remove_banner_image',
        'uploadedUrl' => $insight->bannerImageUrl(),
        'recommended' => '1600 × 800 px · ratio 2:1',
        'previewClass' => 'is-banner',
        'ratio' => '1600:800',
        'ratioLabel' => '1600 × 800 px (ratio 2:1)',
        'help' => 'Optional. The wide picture at the top of the story page. Without one, the card image is used there.',
      ])
    </div>
    <label class="check-row"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $insight->is_featured))> Featured story (shown at the top)</label>
    <label class="check-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $insight->is_active))> Show on the website</label>
  </div>
  <div class="button-row"><button class="btn primary" type="submit">Save story</button></div>
</form>
@endsection

@push('head')
  <link rel="stylesheet" href="{{ asset('assets/vendor/quill/quill.snow.css') }}?v=2.0.3">
@endpush

@push('scripts')
  <script src="{{ asset('assets/vendor/quill/quill.js') }}?v=2.0.3"></script>
  <script src="{{ asset('assets/js/admin-story-editor.js') }}?v=story-editor-1"></script>
@endpush
