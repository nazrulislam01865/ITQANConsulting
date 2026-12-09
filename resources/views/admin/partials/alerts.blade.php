<div id="admin-alert" class="admin-alert-anchor">
@if(session('success'))
  <div class="status" role="status">{{ session('success') }}</div>
@endif
@if(session('status'))
  <div class="status" role="status">{{ session('status') }}</div>
@endif
@if(is_array($note = session('translation_notice')))
  {{-- What saving the English did to each language, so nothing has to be looked up. --}}
  <div class="tr-notice" role="status">
    <p class="tr-notice-title">{{ $note['text'] }}</p>
    <ul>
      @foreach($note['lines'] as $line)
        <li class="tr-notice-{{ $line['state'] }}"><strong>{{ $line['language'] }}:</strong> {{ $line['text'] }}</li>
      @endforeach
    </ul>
    @if($note['link'])<a class="btn small" href="{{ $note['link'] }}">Review now →</a>@endif
  </div>
@endif
@if($errors->any() &&! $__env->hasSection('inline_errors'))
  <div class="error-list" role="alert">
    <strong>Please fix the highlighted issues.</strong>
    <ul>
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif
</div>
