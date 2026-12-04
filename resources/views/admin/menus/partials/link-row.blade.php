{{--
  One editable menu link (header or footer): label, address, shown, Save / Delete.
  Expects $item, $updateUrl, $deleteUrl, and for footer links $groupOptions + $newGroup.
--}}
<div class="link-row {{ (int) session('highlight_item') === $item->id ? 'is-highlighted' : '' }} {{ $item->is_active ? '' : 'is-off' }}" id="link-{{ $item->id }}">
  <form class="link-row-form" method="POST" action="{{ $updateUrl }}">
    @csrf
    @method('PUT')
    <div class="field">
      <label for="link-{{ $item->id }}-label">Label</label>
      <input id="link-{{ $item->id }}-label" name="label" value="{{ $item->label }}" required maxlength="100">
    </div>
    <div class="field">
      <label for="link-{{ $item->id }}-url">Goes to</label>
      <input id="link-{{ $item->id }}-url" name="url" value="{{ $item->url }}" required maxlength="255" placeholder="/#services">
    </div>
    @isset($groupOptions)
      <div class="field">
        <label for="link-{{ $item->id }}-group">Group</label>
        <select id="link-{{ $item->id }}-group" name="group_key">
          @foreach($groupOptions as $key => $title)
            <option value="{{ $key }}" @selected($item->group_key === $key)>{{ $title }}</option>
          @endforeach
        </select>
      </div>
    @endisset
    <label class="check-row"><input type="checkbox" name="is_active" value="1" @checked($item->is_active)> Shown</label>
    <button class="btn small primary" type="submit">Save</button>
  </form>
  <form method="POST" action="{{ $deleteUrl }}" data-confirm="Delete the link “{{ $item->label }}”?">
    @csrf
    @method('DELETE')
    <button class="btn small danger" type="submit">Delete</button>
  </form>
</div>
