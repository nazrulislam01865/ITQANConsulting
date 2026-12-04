{{--
  One admin form field, driven by config/landing.php.
  Expects: $key (e.g. "title" or "settings.note_label"), $field (label, type, help, options),
           $model (HomeSection or HomeSectionItem or null), $imageInput (file input name),
           $removeInput (name of the "Remove image" tick box shown next to a current image).
--}}
@php
  $isSetting = str_starts_with($key, 'settings.');
  $settingName = $isSetting ? substr($key, 9) : null;
  $name = $isSetting ? "settings[{$settingName}]" : $key;
  $stored = $isSetting ? ($model?->settings[$settingName] ?? '') : ($model?->{$key} ?? '');
  $value = old($key, $stored);
  $type = $field['type'] ?? 'text';
  $wide = in_array($type, ['textarea', 'html', 'lines', 'pairs', 'image'], true);
@endphp

<div class="field {{ $wide ? 'full' : '' }}">
  <label>{{ $field['label'] }}</label>

  @if($type === 'image')
    @php($imagePath = $isSetting ? ($model?->settings[$settingName] ?? null) : ($model?->settings['image_path'] ?? null))
    @if($imagePath)
      <div class="current-file">
        <div class="image-preview"><img src="{{ \App\Support\MediaUrl::for($imagePath) }}" alt="Current image"></div>
        @include('admin.partials.remove-file', ['name' => $removeInput, 'label' => 'Remove image'])
      </div>
    @endif
    <input type="file" name="{{ $imageInput }}" accept="image/jpeg,image/png,image/webp">
    <small>JPG, PNG or WEBP, up to 5 MB. Leave empty to keep the current image.</small>
  @elseif(in_array($type, ['textarea', 'html', 'lines', 'pairs'], true))
    <textarea name="{{ $name }}" rows="{{ $type === 'textarea' ? 4 : 3 }}">{{ $value }}</textarea>
  @elseif($type === 'select')
    <select name="{{ $name }}">
      @foreach($field['options'] ?? [] as $optionValue => $optionLabel)
        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
      @endforeach
    </select>
  @else
    <input name="{{ $name }}" value="{{ $value }}" @if($type === 'url') placeholder="https://... or #contact" @endif>
  @endif

  @if(!empty($field['help']))
    <small>{{ $field['help'] }}</small>
  @elseif($type === 'html')
    <small>You can use &lt;br&gt; for a new line and &lt;em&gt;word&lt;/em&gt; for a blue word.</small>
  @elseif($type === 'lines')
    <small>One entry per line.</small>
  @endif
</div>
