{{--
  Repeatable items (cards, buttons, numbers...) of a "landing_" home section.
  One list per item type. Order is changed by dragging a row's handle or with
  Move up / Move down, and is saved at once (public/assets/js/admin.js).
  Every list and row has a stable id (#items-{type}, #item-{id}) so saving,
  adding or deleting comes back to the same place.
--}}
@php
  $itemTypes = $definition['items'] ?? [];
  $editItemId = (int) request('edit_item');
  $editingItem = $section->items->firstWhere('id', $editItemId);
  $addType = request('add_item');
  $addType = array_key_exists((string) $addType, $itemTypes) ? $addType : null;
  $baseUrl = route('admin.home.sections.edit', $section);
  $itemsByType = $section->items->groupBy('item_type');
  $highlightId = (int) session('highlight_item');
  $messageList = session('items_success_list');
@endphp

@if($itemTypes)
  <section class="item-list-panel" id="items" aria-labelledby="items-title">
    <div class="item-list-head">
      <div>
        <h2 id="items-title">Items in this section</h2>
        <p>Drag a row by its handle, or use the arrows, to change the order. The new order is saved at once.</p>
      </div>
      <div class="button-row">
        @foreach($itemTypes as $type => $typeDefinition)
          <a class="btn primary" href="{{ route('admin.home.sections.edit', ['section' => $section, 'add_item' => $type]) }}#section-item-form">Add {{ strtolower($typeDefinition['label']) }}</a>
        @endforeach
      </div>
    </div>

    @if(session('items_success') && ! array_key_exists((string) $messageList, $itemTypes))
      <p class="item-list-message" role="status">{{ session('items_success') }}</p>
    @endif

    @foreach($itemTypes as $type => $typeDefinition)
      @php($list = $itemsByType->get($type, collect())->values())
      <div class="item-list-group" id="items-{{ $type }}">
        @if(count($itemTypes) > 1)
          <h3 class="item-list-group-title">{{ $typeDefinition['label'] }} <span>{{ $list->count() }}</span></h3>
        @endif

        <p class="item-list-message" data-reorder-status role="status" aria-live="polite" @unless(session('items_success') && $messageList === $type) hidden @endunless>{{ $messageList === $type ? session('items_success') : '' }}</p>

        @if($list->isEmpty())
          <div class="empty-list-card">No {{ strtolower($typeDefinition['label']) }} items yet.</div>
        @else
          <div class="table-wrap item-list-table-wrap">
            <table class="admin-table item-list-table">
              <thead>
                <tr><th class="item-order-col"><span class="visually-hidden">Order</span></th><th>Item</th><th>Status</th><th>Action</th></tr>
              </thead>
              <tbody data-reorder-list data-item-type="{{ $type }}" data-url="{{ route('admin.home.items.reorder', $section) }}">
                @foreach($list as $item)
                  @php($itemName = $item->title ?: $item->button_text ?: $item->badge ?: 'Untitled item')
                  <tr id="item-{{ $item->id }}" data-reorder-item data-id="{{ $item->id }}"
                      class="{{ $editingItem?->is($item) ? 'is-editing' : '' }} {{ $highlightId === $item->id ? 'is-highlighted' : '' }}">
                    <td class="item-order-cell">
                      <div class="item-order">
                        <button type="button" class="item-handle" data-reorder-handle aria-label="Reorder {{ $itemName }}. Drag, or press the up and down arrow keys." title="Drag to reorder">
                          <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
                        </button>
                        <span class="item-position" data-reorder-position>{{ $loop->iteration }}</span>
                      </div>
                    </td>
                    <td>
                      <strong>{{ $itemName }}</strong>
                      @if($item->text)<small>{{ \Illuminate\Support\Str::limit(strip_tags($item->text), 95) }}</small>@endif
                    </td>
                    <td><span class="pill {{ $item->is_active ? '' : 'off' }}">{{ $item->is_active ? 'Active' : 'Hidden' }}</span></td>
                    <td>
                      <div class="item-list-actions">
                        <button type="button" class="btn small icon-btn" data-reorder-move="up" aria-label="Move {{ $itemName }} up" title="Move up" @disabled($loop->first)>
                          <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 15 6-6 6 6"/></svg>
                        </button>
                        <button type="button" class="btn small icon-btn" data-reorder-move="down" aria-label="Move {{ $itemName }} down" title="Move down" @disabled($loop->last)>
                          <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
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
      </div>
    @endforeach
  </section>

  @php($formItem = $editingItem)
  @php($formType = $editingItem?->item_type ?? $addType)

  @if($formType && isset($itemTypes[$formType]))
    @php($formList = $itemsByType->get($formType, collect())->values())
    <form id="section-item-form" class="form-card list-form-card" method="POST" enctype="multipart/form-data"
          action="{{ $formItem ? route('admin.home.items.update', $formItem) : route('admin.home.items.store', $section) }}">
      @csrf
      @if($formItem) @method('PUT') @endif
      <input type="hidden" name="item_type" value="{{ $formType }}">

      <div class="list-form-head">
        <div>
          <h3>{{ $formItem ? 'Edit' : 'Add' }} {{ strtolower($itemTypes[$formType]['label']) }}</h3>
          <p class="item-form-position">
            @if($formItem)
              Position {{ $formList->search(fn ($listItem) => $listItem->is($formItem)) + 1 }} of {{ $formList->count() }}. Change it in the list above.
            @else
              It will be added at the end of the list. You can move it afterwards.
            @endif
          </p>
        </div>
        <a class="btn small" href="{{ $baseUrl }}{{ $formItem ? '#item-' . $formItem->id : '#items-' . $formType }}">Cancel</a>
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
        <label class="check-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $formItem?->is_active ?? true))> Show this item</label>
      </div>
      <div class="button-row"><button class="btn primary" type="submit">Save item</button></div>
    </form>
  @endif
@endif
