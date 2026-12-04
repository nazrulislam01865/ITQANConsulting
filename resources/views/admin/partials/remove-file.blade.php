{{-- "Remove" tick box shown next to a current upload. Expects $name and $label.
     If a new file is chosen in the same save, the new file is kept instead. --}}
<label class="remove-file">
  <input type="checkbox" name="{{ $name }}" value="1">
  <span>{{ $label }}</span>
  <small>Takes effect when you save. A new file chosen below replaces it instead.</small>
</label>
