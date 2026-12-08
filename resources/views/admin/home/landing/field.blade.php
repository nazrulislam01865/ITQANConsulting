{{--
  One admin form field, driven by config/landing.php.
  Expects: $key (e.g. "title" or "settings.note_label"), $field (label, type, help, options, default),
           $model (HomeSection or HomeSectionItem or null), $imageInput (file input name),
           $removeInput (hidden input that asks to clear the upload: "Restore default" / "Remove").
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
  @if($type === 'image')
    @php
      // The picture in use: an upload, or the one shipped with the site. Sections keep it in
      // settings[<name>] (never saved = the config default); items in settings.image_path,
      // else settings.default_image_path. Removing it leaves the placeholder.
      $modelSettings = is_array($model?->settings) ? $model->settings : [];
      $uploadPath = $isSetting
          ? ($modelSettings[$settingName] ?? null)
          : (($modelSettings['image_path'] ?? null) ?: ($modelSettings['default_image_path'] ?? null));
      // Never saved: the site shows the picture shipped in config/landing.php. It is not an upload,
      // so it is labelled "Default" and kept apart from uploads.
      $shippedPath = $isSetting && ! array_key_exists($settingName, $modelSettings) ? ($field['default'] ?? null) : null;
      $usesPlaceholder = $field['placeholder'] ?? true;
      $plainName = \App\Support\AdminUpload::plainName($field['label']);
      if ($model instanceof \App\Models\HomeSection) {
          $plainName = \App\Support\AdminUpload::plainTitle(config('landing.sections.' . $model->section_key . '.admin_title', $model->admin_title)) . ' ' . $plainName;
      }
    @endphp
    @include('admin.partials.media-field', [
      'id' => 'media-' . \Illuminate\Support\Str::slug($imageInput),
      'label' => $field['label'],
      'name' => $plainName,
      'input' => $imageInput,
      'errorKey' => str_replace(['[', ']'], ['.', ''], $imageInput),
      'removeInput' => $removeInput,
      'uploadedUrl' => \App\Support\MediaUrl::for(is_string($uploadPath) ? $uploadPath : null),
      'defaultUrl' => $usesPlaceholder ? \App\Support\MediaUrl::for(is_string($shippedPath) ? $shippedPath : null) : null,
      'placeholderUrl' => $usesPlaceholder ? \App\Support\MediaUrl::placeholder() : null,
      'recommended' => $field['size'] ?? null,
      'previewClass' => $settingName === null && ($model?->item_type ?? null) === 'logo' ? 'is-logo' : null,
    ])
  @else
    <label>{{ $field['label'] }}</label>
  @endif

  @if(in_array($type, ['textarea', 'html', 'lines', 'pairs'], true))
    <textarea name="{{ $name }}" rows="{{ $type === 'textarea' ? 4 : 3 }}">{{ $value }}</textarea>
  @elseif($type === 'select')
    <select name="{{ $name }}">
      @foreach($field['options'] ?? [] as $optionValue => $optionLabel)
        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
      @endforeach
    </select>
  @elseif($type === 'icon')
    {{-- Icon name from config/icons.php (Lucide); the browser suggests the names. --}}
    <div class="icon-field">
      <span class="icon-field-preview" aria-hidden="true">{{ \App\Support\Icon::badge($value, 20) }}</span>
      <input name="{{ $name }}" value="{{ $value }}" list="admin-icon-names" autocomplete="off" placeholder="e.g. arrow-up-right">
    </div>
    @once
      <datalist id="admin-icon-names">
        @foreach(\App\Support\Icon::names() as $iconName)
          <option value="{{ $iconName }}"></option>
        @endforeach
      </datalist>
    @endonce
  @elseif($type !== 'image')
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
