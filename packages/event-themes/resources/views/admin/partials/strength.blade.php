{{-- A 0–100 setting of an area. Empty = the preset's value, else the default. --}}
@php
  $current = old("settings.$key.$name", $own['settings'][$key][$name] ?? '');
  $inherited = $preset['settings'][$key][$name] ?? null;
  $shown = $current !== '' ? (int) $current : (int) ($inherited ?? $default);
@endphp
<div class="field" data-et-strength>
  <label for="r-{{ $key }}-{{ $name }}">{{ $label }}: <output data-et-output>{{ $shown }}%</output></label>
  <input type="range" id="r-{{ $key }}-{{ $name }}" min="0" max="100" step="5" value="{{ $shown }}" data-et-range>
  {{-- The range always has a value, so the saved value lives in this box: empty until the slider is moved. --}}
  <input type="hidden" name="settings[{{ $key }}][{{ $name }}]" value="{{ $current }}" data-et-range-value>
  <span class="et-muted et-small" data-et-range-hint>{{ $current !== '' ? 'Set here' : ($inherited !== null ? 'From the preset' : 'Default') }}</span>
</div>
