{{--
  One page area in the event or preset form: its colours, images, decoration and strength.
  $area (from Areas), $source (ThemeEvent or ThemePreset), $isEvent
--}}
@php
  $key = $area['key'];
  $own = (array) ($source->values ?? []);
  $preset = $isEvent ? (array) ($source->preset?->values ?? []) : [];
  $hasOwn = ! empty($own['colors'][$key]) || ! empty($own['images'][$key]) || ! empty($own['settings'][$key]);
  $hasError = collect($errors->keys())->contains(fn ($k) => str_contains($k, '.' . $key . '.'));
  $slots = app(\Itqan\EventThemes\Http\DesignForm::class)->slots($area);
  $disk = \Illuminate\Support\Facades\Storage::disk((string) config('event-themes.images.disk', 'public'));
  $countOwn = count($own['colors'][$key] ?? []) + count($own['images'][$key] ?? []);
@endphp
<details class="et-area" @if($hasOwn || $hasError || ($open ?? false)) open @endif>
  <summary>
    <span>{{ $area['label'] }}</span>
    <small>{{ $countOwn ? $countOwn . ' changed' : ($isEvent && (! empty($preset['colors'][$key]) || ! empty($preset['images'][$key])) ? 'From the preset' : 'Normal design') }}</small>
  </summary>
  <div class="et-area-body">
    @if($area['help'])<p>{{ $area['help'] }}</p>@endif

    @if($area['colors'])
      <div class="et-colors">
        @foreach($area['colors'] as $role => $color)
          @php
            $name = "colors[$key][$role]";
            $dot = "colors.$key.$role";
            $value = old($dot, $own['colors'][$key][$role] ?? '');
            $inherited = $preset['colors'][$key][$role] ?? null;
            $fallback = $inherited ?? $color['default'];
            $hint = $inherited ? 'Preset: ' . $inherited : ($color['default'] ? 'Normal: ' . $color['default'] : 'Normal design');
          @endphp
          <div class="et-color" data-et-color data-area="{{ $key }}" data-role="{{ $role }}" data-default="{{ $color['default'] }}">
            <label for="c-{{ $key }}-{{ $role }}">{{ $color['label'] }}</label>
            <div class="et-color-row">
              <input type="color" value="{{ \Itqan\EventThemes\Areas::hex($value) ?? $fallback ?? '#000000' }}" aria-label="Pick {{ mb_strtolower($color['label']) }}" data-et-picker>
              <input type="text" id="c-{{ $key }}-{{ $role }}" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $fallback ?? 'not changed' }}" maxlength="7" spellcheck="false" autocomplete="off" data-et-hex @error($dot) aria-invalid="true" @enderror>
              <button type="button" data-et-clear title="Use the {{ $isEvent ? 'preset or normal' : 'normal' }} colour">Clear</button>
            </div>
            <small data-et-hint>{{ $value !== '' ? 'Changed here' : $hint }}</small>
          </div>
        @endforeach
      </div>
    @endif

    @if($slots)
      <div class="et-images">
        @foreach($slots as $slot => $image)
          @php
            $ownPath = $own['images'][$key][$slot] ?? null;
            $presetPath = $preset['images'][$key][$slot] ?? null;
            $shown = $ownPath ?: $presetPath;
            $focus = old("settings.$key.{$slot}_focus", $own['settings'][$key][$slot . '_focus'] ?? '');
          @endphp
          <div class="et-image">
            <label for="i-{{ $key }}-{{ $slot }}">{{ $image['label'] }}</label>
            <span class="et-muted et-small">{{ $image['width'] }} × {{ $image['height'] }} px or the same shape · JPG, PNG or WebP · up to {{ round(config('event-themes.images.max_kb', 1024) / 1024, 1) }} MB</span>
            @if($shown)
              <img src="{{ $disk->url($shown) }}" alt="">
              <span class="et-muted et-small">{{ $ownPath ? 'This event’s image' : 'From the preset' }}</span>
            @endif
            <input type="file" id="i-{{ $key }}-{{ $slot }}" name="images[{{ $key }}][{{ $slot }}]" accept="{{ collect(config('event-themes.images.mimes', []))->map(fn ($m) => '.' . $m)->implode(',') }}">
            @if($ownPath)
              <label class="check-row"><input type="checkbox" name="remove_images[{{ $key }}][{{ $slot }}]" value="1"> Remove this image{{ $presetPath ? ' (the preset’s shows instead)' : '' }}</label>
            @endif
            @if(! empty($image['focus']))
              <div class="field" style="margin: 10px 0 0">
                <label for="f-{{ $key }}-{{ $slot }}">Focus point <span class="et-muted">(optional)</span></label>
                <input id="f-{{ $key }}-{{ $slot }}" name="settings[{{ $key }}][{{ $slot }}_focus]" value="{{ $focus }}" placeholder="50% 50%" pattern="\d{1,3}% \d{1,3}%">
                <span class="et-muted et-small">Across and down, e.g. 70% 40%: this part stays in view when the screen crops the picture.</span>
              </div>
            @endif
            @if(! empty($image['cover']))
              <div style="margin-top: 10px">
                @include('event-themes::admin.partials.strength', ['name' => $slot . '_strength', 'label' => 'Image strength', 'default' => 100])
              </div>
            @endif
            @if($image['help'] ?? null)<p class="et-muted et-small" style="margin: 6px 0 0">{{ $image['help'] }}</p>@endif
          </div>
        @endforeach
      </div>
    @endif

    @if($area['art'] || $area['strength'])
      <div class="et-inline">
        @if($area['art'])
          @php($side = old("settings.$key.art_side", $own['settings'][$key]['art_side'] ?? ''))
          <div class="field">
            <label for="s-{{ $key }}-side">Decoration side</label>
            <select id="s-{{ $key }}-side" name="settings[{{ $key }}][art_side]">
              <option value="">{{ $isEvent ? 'Preset’s choice' : 'End side' }}</option>
              <option value="start" @selected($side === 'start')>Start side (left in English, right in Arabic)</option>
              <option value="end" @selected($side === 'end')>End side (right in English, left in Arabic)</option>
            </select>
          </div>
          @include('event-themes::admin.partials.strength', ['name' => 'art_strength', 'label' => 'Decoration strength', 'default' => 35])
        @endif
        @if($area['strength'])
          @include('event-themes::admin.partials.strength', ['name' => 'strength', 'label' => $area['strength']['label'], 'default' => $area['strength']['default']])
        @endif
      </div>
    @endif
  </div>
</details>
