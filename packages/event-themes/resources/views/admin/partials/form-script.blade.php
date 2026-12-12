{{-- Colour boxes (picker and #hex text kept in step), sliders, and the preset's colours as hints. --}}
<script>
(function () {
  var form = document.querySelector('[data-et-form]');
  if (!form) return;
  var hexPattern = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;
  var presets = JSON.parse(form.getAttribute('data-presets') || '{}');

  function full(hex) {
    hex = hex.toLowerCase();
    return hex.length === 4 ? '#' + hex[1] + hex[1] + hex[2] + hex[2] + hex[3] + hex[3] : hex;
  }

  function presetColor(box) {
    var select = form.querySelector('[name="preset_id"]');
    var id = select ? select.value : '';
    var colors = (presets[id] || {})[box.dataset.area] || {};
    return colors[box.dataset.role] || null;
  }

  function refresh(box) {
    var text = box.querySelector('[data-et-hex]');
    var picker = box.querySelector('[data-et-picker]');
    var hint = box.querySelector('[data-et-hint]');
    var value = text.value.trim();
    var inherited = presetColor(box);
    var fallback = inherited || box.dataset.default || '';
    text.placeholder = fallback || 'not changed';
    if (value === '') {
      text.removeAttribute('aria-invalid');
      if (fallback) picker.value = fallback;
      hint.textContent = inherited ? 'Preset: ' + inherited : (box.dataset.default ? 'Normal: ' + box.dataset.default : 'Normal design');
    } else if (hexPattern.test(value)) {
      text.removeAttribute('aria-invalid');
      picker.value = full(value);
      hint.textContent = 'Changed here';
    } else {
      text.setAttribute('aria-invalid', 'true');
      hint.textContent = 'Write it as # and six letters or numbers, e.g. #0c2927';
    }
  }

  form.querySelectorAll('[data-et-color]').forEach(function (box) {
    var text = box.querySelector('[data-et-hex]');
    box.querySelector('[data-et-picker]').addEventListener('input', function (e) {
      text.value = e.target.value;
      refresh(box);
    });
    text.addEventListener('input', function () { refresh(box); });
    box.querySelector('[data-et-clear]').addEventListener('click', function () {
      text.value = '';
      refresh(box);
      text.focus();
    });
  });

  var presetSelect = form.querySelector('[name="preset_id"]');
  if (presetSelect) {
    presetSelect.addEventListener('change', function () {
      form.querySelectorAll('[data-et-color]').forEach(refresh);
    });
  }

  form.querySelectorAll('[data-et-strength]').forEach(function (box) {
    var range = box.querySelector('[data-et-range]');
    range.addEventListener('input', function () {
      box.querySelector('[data-et-range-value]').value = range.value;
      box.querySelector('[data-et-output]').textContent = range.value + '%';
      box.querySelector('[data-et-range-hint]').textContent = 'Set here';
    });
  });
})();
</script>
