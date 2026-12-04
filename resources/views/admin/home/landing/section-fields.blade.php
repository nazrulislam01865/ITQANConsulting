{{-- Section form for a "landing_" home section. Fields come from config/landing.php. --}}
<div class="form-grid">
  @foreach($definition['fields'] ?? [] as $key => $field)
    @include('admin.home.landing.field', [
      'key' => $key,
      'field' => $field,
      'model' => $section,
      'imageInput' => 'images[' . substr($key, 9) . ']',
      'removeInput' => 'remove_images[' . substr($key, 9) . ']',
    ])
  @endforeach
  <label class="check-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $section->is_active))> Show this section on the website</label>
</div>
