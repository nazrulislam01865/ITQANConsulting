@extends('admin.layouts.app')

@section('title', 'Header menu')

@section('content')
<div class="page-head">
  <div>
    <h2>Header menu.</h2>
    <p>Links in the top navigation of the website, left to right. The first five show in the bar and the rest go under "More". Use /#section for a part of the home page (for example /#services), /insights, or a full https:// address.</p>
  </div>
  <div class="button-row">
    <a class="btn" href="{{ route('admin.translations.list', ['group' => 'header_menu']) }}">Translations</a>
  </div>
</div>

<form class="form-card link-add" method="POST" action="{{ route('admin.header-menu.store') }}">
  @csrf
  <h3>Add a link</h3>
  <div class="form-grid">
    <div class="field"><label for="new-label">Label</label><input id="new-label" name="label" value="{{ old('label') }}" required maxlength="80"></div>
    <div class="field"><label for="new-url">Goes to</label><input id="new-url" name="url" value="{{ old('url') }}" required maxlength="255" placeholder="/#services"></div>
  </div>
  <label class="check-row"><input type="checkbox" name="is_active" value="1" checked> Shown</label>
  <div class="button-row"><button class="btn primary" type="submit">Add link</button></div>
</form>

<section class="item-list-panel" id="links" aria-labelledby="links-title">
  <div class="item-list-head">
    <div>
      <h2 id="links-title">Links</h2>
      <p>{{ $items->count() }} {{ \Illuminate\Support\Str::plural('link', $items->count()) }}.</p>
    </div>
  </div>
  <p class="item-list-message" role="status" @unless(session('list_success')) hidden @endunless>{{ session('list_success') }}</p>

  @forelse($items as $item)
    @include('admin.menus.partials.link-row', [
      'item' => $item,
      'updateUrl' => route('admin.header-menu.update', $item),
      'deleteUrl' => route('admin.header-menu.destroy', $item),
    ])
  @empty
    <div class="empty-list-card">No links yet. Add the first one above.</div>
  @endforelse
</section>
@endsection
