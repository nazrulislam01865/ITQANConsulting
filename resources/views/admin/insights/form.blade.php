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
      <label>Story text</label>
      <textarea name="body" rows="14">{{ old('body', $insight->body) }}</textarea>
      <small>Start a line with "## " to make it a heading. Every other line becomes a paragraph.</small>
    </div>
    <div class="field full">
      <label>Image</label>
      @if($insight->image_path)
        <div class="current-file">
          <div class="image-preview"><img src="{{ $insight->imageUrl() }}" alt="Current image"></div>
          @include('admin.partials.remove-file', ['name' => 'remove_image', 'label' => 'Remove image'])
        </div>
      @endif
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
      <small>JPG, PNG or WEBP, up to 5 MB. Without an image the card shows a plain blue panel.</small>
    </div>
    <label class="check-row"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $insight->is_featured))> Featured story (shown at the top)</label>
    <label class="check-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $insight->is_active))> Show on the website</label>
  </div>
  <div class="button-row"><button class="btn primary" type="submit">Save story</button></div>
</form>
@endsection
