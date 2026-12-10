@extends('admin.layouts.app')

@section('title', 'Footer menu')

@section('content')
<div class="page-head">
  <div>
    <h2>Footer menu.</h2>
    <p>Link groups in the website footer. Use /#section for a part of the home page (for example /#services), /insights, or a full https:// address.</p>
  </div>
  <div class="button-row">
    <a class="btn" href="{{ route('translation-engine.list', ['group' => 'footer_menu']) }}">Translations</a>
  </div>
</div>

<form class="form-card link-add" method="POST" action="{{ route('admin.footer-menu.store') }}">
  @csrf
  <h3>Add a link</h3>
  <div class="form-grid">
    <div class="field"><label for="new-label">Label</label><input id="new-label" name="label" value="{{ old('label') }}" required maxlength="100"></div>
    <div class="field"><label for="new-url">Goes to</label><input id="new-url" name="url" value="{{ old('url') }}" required maxlength="255" placeholder="/#services"></div>
    <div class="field">
      <label for="new-group">Group</label>
      <select id="new-group" name="group_key">
        @foreach($groupOptions as $key => $title)
          <option value="{{ $key }}" @selected(old('group_key') === $key)>{{ $title }}</option>
        @endforeach
        <option value="{{ $newGroup }}" @selected(old('group_key') === $newGroup)>New group…</option>
      </select>
    </div>
    <div class="field"><label for="new-group-name">New group name <span class="muted">(only for “New group…”)</span></label><input id="new-group-name" name="new_group" value="{{ old('new_group') }}" maxlength="80"></div>
  </div>
  <label class="check-row"><input type="checkbox" name="is_active" value="1" checked> Shown</label>
  <div class="button-row"><button class="btn primary" type="submit">Add link</button></div>
</form>

<p class="item-list-message" role="status" @unless(session('list_success')) hidden @endunless>{{ session('list_success') }}</p>

@forelse($groups as $groupKey => $links)
  <section class="item-list-panel" id="group-{{ $groupKey }}" aria-labelledby="group-{{ $groupKey }}-title">
    <div class="item-list-head">
      <div>
        <h2 id="group-{{ $groupKey }}-title">{{ $links->first()->group_title }}</h2>
        <p>{{ $links->count() }} {{ \Illuminate\Support\Str::plural('link', $links->count()) }}.</p>
      </div>
    </div>
    @foreach($links as $item)
      @include('admin.menus.partials.link-row', [
        'item' => $item,
        'updateUrl' => route('admin.footer-menu.update', $item),
        'deleteUrl' => route('admin.footer-menu.destroy', $item),
        'groupOptions' => $groupOptions,
        'newGroup' => $newGroup,
      ])
    @endforeach
  </section>
@empty
  <div class="empty-list-card">No footer links yet. Add the first one above.</div>
@endforelse
@endsection
