<div id="admin-alert" class="admin-alert-anchor">
@if(session('success'))
  <div class="status" role="status">{{ session('success') }}</div>
@endif
@if(session('status'))
  <div class="status" role="status">{{ session('status') }}</div>
@endif
@if($errors->any() && ! $__env->hasSection('inline_errors'))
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
