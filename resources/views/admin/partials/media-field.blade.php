{{--
  Admin media field: current file card + drop zone, used for every image and audio upload.
  Behaviour (preview, drag and drop, size/type check, pending restore) lives in public/assets/js/admin.js.

  Expects:
    $id           unique id for the file input
    $label        visible field label
    $name         plain name used in messages, e.g. "Hero background photo"
    $input        file input name, e.g. "images[image]"
    $errorKey     validation key, e.g. "images.image"
  Optional:
    $removeInput  hidden input sent as 1 to clear the upload ("Restore default" / "Remove")
    $uploadedUrl  URL of the current admin upload (null when none)
    $defaultUrl   URL of the shipped default (null when the field has none)
    $placeholderUrl  image the website shows when nothing is set; Remove then leads back to it
    $missing      true when an upload is saved but its file is gone
    $kind         "image" (default) or "audio"
    $types        allowed extensions, e.g. ['jpg','jpeg','png','webp']
    $maxKb        size limit in KB (default 5 MB)
    $help         extra help line
    $previewClass extra class for the thumbnail, e.g. "is-logo"
    $typeSentence wording for a wrong type, e.g. "an ICO, PNG, WEBP or JPG file"
    $currentBadge badge text when the file cannot be told apart as default or upload (favicon)
--}}
@php
  $kind = $kind ?? 'image';
  $types = $types ?? ($kind === 'audio' ? ['mp3', 'wav', 'ogg', 'm4a'] : ['jpg', 'jpeg', 'png', 'webp']);
  $maxKb = $maxKb ?? \App\Support\AdminUpload::MAX_KB;
  $uploadedUrl = $uploadedUrl ?? null;
  $defaultUrl = $defaultUrl ?? null;
  $placeholderUrl = $placeholderUrl ?? null;
  $removeInput = $removeInput ?? null;
  $shownUrl = $uploadedUrl ?: $defaultUrl;
  $canClear = $removeInput && ($uploadedUrl || ! empty($missing));
  $clearLabel = $defaultUrl ? 'Restore default' : 'Remove';
  $pendingText = $defaultUrl ? 'The default will be restored when you save.' : ($placeholderUrl ? 'The image will be removed when you save, and the placeholder will show.' : 'The file will be removed when you save.');
  $typeLabel = strtoupper(implode(', ', array_diff($types, ['jpeg'])));
  $typeSentence = $typeSentence ?? ($kind === 'audio' ? 'an MP3, WAV, OGG or M4A file' : 'a JPG, PNG or WEBP image');
  $serverBytes = \App\Support\AdminUpload::serverLimitBytes();
  $error = $errors->first($errorKey);
  $removeRequested = $removeInput && old(str_replace(['[', ']'], ['.', ''], $removeInput)) === '1';
@endphp

<fieldset class="media-field {{ $removeRequested ? 'is-pending' : '' }}" data-media-field
          data-name="{{ $name }}" data-kind="{{ $kind }}" data-types="{{ implode(',', $types) }}"
          data-type-sentence="{{ $typeSentence }}" data-max-bytes="{{ $maxKb * 1024 }}"
          @if($serverBytes) data-server-bytes="{{ $serverBytes }}" data-server-label="{{ \App\Support\AdminUpload::serverLimitLabel() }}" @endif>
  <legend>{{ $label }}</legend>

  @if($placeholderUrl && ! $shownUrl && empty($missing))
    {{-- Nothing set: the site shows the placeholder image here. --}}
    <div class="media-card is-empty" data-media-current>
      <div class="media-thumb {{ $previewClass ?? '' }}">
        <img src="{{ $placeholderUrl }}" alt="Placeholder image">
      </div>
      <div class="media-meta">
        <span class="media-badge is-default">No image yet</span>
        <p class="media-note">The website shows this placeholder until you upload an image.</p>
      </div>
    </div>
  @endif

  @if($shownUrl || ! empty($missing))
    <div class="media-card" data-media-current>
      <div class="media-thumb {{ $previewClass ?? '' }} {{ $kind === 'audio' ? 'is-audio' : '' }}">
        @if(! $shownUrl)
          <span class="media-thumb-empty">File not found</span>
        @elseif($kind === 'audio')
          <audio controls preload="none" src="{{ $shownUrl }}" aria-label="Current {{ $name }}"></audio>
        @else
          <img src="{{ $shownUrl }}" alt="Current {{ $name }}">
        @endif
      </div>
      <div class="media-meta">
        @if(! empty($currentBadge))
          <span class="media-badge is-default">{{ $currentBadge }}</span>
          <p class="media-note">The file in use now.</p>
        @elseif($placeholderUrl && $uploadedUrl)
          <span class="media-badge is-uploaded">In use</span>
          <p class="media-note">Shown on the website now. Remove it to show the placeholder instead.</p>
        @elseif($uploadedUrl)
          <span class="media-badge is-uploaded">Uploaded</span>
          <p class="media-note">Uploaded in the admin. @if($defaultUrl)The default is kept and can be restored.@endif</p>
        @elseif(! empty($missing))
          <span class="media-badge is-missing">Missing</span>
          <p class="media-note">The saved file was not found. Upload it again or {{ strtolower($clearLabel) }}.</p>
        @else
          <span class="media-badge is-default">Default</span>
          <p class="media-note">The standard {{ $kind === 'audio' ? 'clip' : 'image' }} from the website design.</p>
        @endif

        <div class="media-actions">
          <button type="button" class="btn small" data-media-browse aria-controls="{{ $id }}">Replace</button>
          @if($canClear)
            <button type="button" class="btn small media-clear" data-media-clear>{{ $clearLabel }}</button>
          @endif
        </div>

        @if($canClear)
          <p class="media-pending" data-media-pending role="status" @if(! $removeRequested) hidden @endif>
            <span>{{ $pendingText }}</span>
            <button type="button" class="media-link" data-media-undo>Undo</button>
          </p>
        @endif
      </div>
    </div>
  @endif

  @if($canClear)
    <input type="hidden" name="{{ $removeInput }}" value="{{ $removeRequested ? '1' : '0' }}" data-media-remove>
  @endif

  <label class="media-drop" for="{{ $id }}" data-media-drop>
    <input class="media-input" id="{{ $id }}" type="file" name="{{ $input }}"
           accept="{{ implode(',', array_map(fn ($type) => '.' . $type, $types)) }}"
           aria-label="Choose a {{ $shownUrl ? 'new ' : '' }}file for {{ $label }}" aria-describedby="{{ $id }}-hint {{ $id }}-error" @if($error) aria-invalid="true" @endif>
    <span class="media-drop-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
    </span>
    <span class="media-drop-text">
      <strong>{{ $shownUrl ? 'Drag a new file here' : 'Drag a file here' }}</strong> or <span class="media-browse">browse</span>
    </span>
    <span class="media-hint" id="{{ $id }}-hint">{{ $typeLabel }} · up to {{ intdiv($maxKb, 1024) ?: 1 }} MB @if(! empty($help))· {{ $help }}@endif</span>
  </label>

  <div class="media-card is-chosen" data-media-chosen hidden>
    <div class="media-thumb {{ $previewClass ?? '' }} {{ $kind === 'audio' ? 'is-audio' : '' }}" data-media-chosen-preview></div>
    <div class="media-meta">
      <span class="media-badge is-new">New file</span>
      <p class="media-file" data-media-chosen-name></p>
      <p class="media-note">Replaces the current file when you save.</p>
      <div class="media-actions">
        <button type="button" class="btn small" data-media-unchoose>Cancel</button>
      </div>
    </div>
  </div>

  <p class="media-error" id="{{ $id }}-error" data-media-error role="alert" @if(! $error) hidden @endif>{{ $error }}</p>
</fieldset>
