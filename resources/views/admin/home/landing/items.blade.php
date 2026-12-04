{{-- Repeatable items (cards, buttons, numbers...) of a "landing_" home section. --}}
@php
  $itemTypes = $definition['items'] ?? [];
  $editItemId = (int) request('edit_item');
  $editingItem = $section->items->firstWhere('id', $editItemId);
  $addType = request('add_item');
  $addType = array_key_exists((string) $addType, $itemTypes) ? $addType : null;
  $baseUrl = route('admin.home.sections.edit', $section);
@endphp

@if($itemTypes)
  <section class="item-list-panel">
    <div class="item-list-head">
      <div>
        <h2>Items in this section</h2>
        <p>{{ $section->items->count() }} saved item(s). Lower order number shows first.</p>
      </div>
      <div class="button-row">
        @foreach($itemTypes as $type => $typeDefinition)
          <a class="btn primary" href="{{ route('admin.home.sections.edit', ['section' => $section, 'add_item' => $type]) }}#section-item-form">Add {{ strtolower($typeDefinition['label']) }}</a>
        @endforeach
      </div>
    </div>

    @if($section->items->isEmpty())
      <div class="empty-list-card">No items added yet.</div>
    @else
      <div class="table-wrap item-list-table-wrap">
        <table class="admin-table item-list-table">
          <thead>
            <tr><th>Item</th><th>Type</th><th>Order</th><th>Status</th><th>Action</th></tr>
          </thead>
          <tbody>
            @foreach($section->items as $item)
              <tr class="{{ $editingItem?->is($item) ? 'is-editing' : '' }}">
                <td>
                  <strong>{{ $item->title ?: $item->button_text ?: $item->badge ?: 'Untitled item' }}</strong>
                  @if($item->text)<small>{{ \Illuminate\Support\Str::limit(strip_tags($item->text), 95) }}</small>@endif
                </td>
                <td><span class="pill">{{ $itemTypes[$item->item_type]['label'] ?? $item->item_type }}</span></td>
                <td><span class="pill">{{ $item->sort_order }}</span></td>
                <td><span class="pill {{ $item->is_active ? '' : 'off' }}">{{ $item->is_active ? 'Active' : 'Hidden' }}</span></td>
                <td>
                  <div class="item-list-actions">
                    <a class="btn small" href="{{ route('admin.home.sections.edit', ['section' => $section, 'edit_item' => $item->id]) }}#section-item-form">Edit</a>
                    <form method="POST" action="{{ route('admin.home.items.destroy', $item) }}" data-confirm="Delete this item?">
                      @csrf
                      @method('DELETE')
                      <button class="btn danger small" type="submit">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  @php($formItem = $editingItem)
  @php($formType = $editingItem?->item_type ?? $addType)

  @if($formType && isset($itemTypes[$formType]))
    <form id="section-item-form" class="form-card list-form-card" method="POST" enctype="multipart/form-data"
          action="{{ $formItem ? route('admin.home.items.update', $formItem) : route('admin.home.items.store', $section) }}">
      @csrf
      @if($formItem) @method('PUT') @endif
      <input type="hidden" name="item_type" value="{{ $formType }}">

      <div class="list-form-head">
        <div>
          <h3>{{ $formItem ? 'Edit' : 'Add' }} {{ strtolower($itemTypes[$formType]['label']) }}</h3>
        </div>
        <a class="btn small" href="{{ $baseUrl }}">Cancel</a>
      </div>

      <div class="form-grid">
        @foreach($itemTypes[$formType]['fields'] as $key => $field)
          @include('admin.home.landing.field', [
            'key' => $key,
            'field' => $field,
            'model' => $formItem,
            'imageInput' => 'image',
            'removeInput' => 'remove_image',
          ])
        @endforeach
        <div class="field">
          <label>Order</label>
          <input type="number" min="0" max="999" step="10" name="sort_order" value="{{ old('sort_order', $formItem?->sort_order) }}" placeholder="Leave empty to add at the end">
        </div>
        <label class="check-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $formItem?->is_active ?? true))> Show this item</label>
      </div>
      <div class="button-row"><button class="btn primary" type="submit">Save item</button></div>
    </form>
  @endif
@endif
