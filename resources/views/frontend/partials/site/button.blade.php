{{-- Expects $button = ['text', 'url', 'class']. Optional $icon and $extraClass. --}}
@if(!empty($button))
  <a class="button {{ $button['class'] ?? 'blue' }} {{ $extraClass ?? '' }}" href="{{ $button['url'] ?: '#contact' }}">
    {{ $button['text'] }}@if(!empty($icon)) <span class="button-icon" aria-hidden="true">{{ \App\Support\Icon::badge($icon, 16) }}</span>@endif
  </a>
@endif
