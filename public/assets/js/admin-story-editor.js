// Rich text editor for the Insights "Story text" box (admin/insights/form.blade.php).
// Uses Quill (assets/vendor/quill). The editor sends HTML; the server keeps it as clean
// story lines (App\Support\StoryText), so only the formats listed here are ever stored.
// Without JavaScript the box stays a plain text area and still works.
(function () {
  'use strict';

  var textarea = document.querySelector('textarea[data-story-editor]');
  if (!textarea || typeof window.Quill === 'undefined') return;

  var form = textarea.form;
  var wrapper = document.createElement('div');
  wrapper.className = 'story-editor';
  var host = document.createElement('div');
  host.className = 'story-editor-area';
  wrapper.appendChild(host);
  textarea.insertAdjacentElement('afterend', wrapper);
  textarea.hidden = true;
  textarea.classList.add('is-replaced');

  var quill = new window.Quill(host, {
    theme: 'snow',
    placeholder: 'Write the story here. Use the Heading button for section titles.',
    formats: ['header', 'bold', 'italic', 'underline', 'link', 'list', 'blockquote'],
    modules: {
      toolbar: [
        [{ header: [2, 3, false] }],
        ['bold', 'italic', 'underline', 'link'],
        [{ list: 'bullet' }, { list: 'ordered' }],
        ['blockquote'],
        ['clean']
      ]
    }
  });

  // The saved story, as HTML.
  var start = textarea.dataset.html || '';
  if (start) quill.setContents(quill.clipboard.convert({ html: start }), 'silent');

  // Names for the toolbar buttons (screen readers and tooltips).
  var names = {
    '.ql-bold': 'Bold (Ctrl+B)',
    '.ql-italic': 'Italic (Ctrl+I)',
    '.ql-underline': 'Underline (Ctrl+U)',
    '.ql-link': 'Add a link',
    '.ql-list[value="bullet"]': 'Bulleted list',
    '.ql-list[value="ordered"]': 'Numbered list',
    '.ql-blockquote': 'Quote',
    '.ql-clean': 'Clear formatting'
  };
  var toolbar = wrapper.querySelector('.ql-toolbar');
  if (toolbar) {
    toolbar.setAttribute('role', 'toolbar');
    toolbar.setAttribute('aria-label', 'Text formatting');
    Object.keys(names).forEach(function (selector) {
      var button = toolbar.querySelector(selector);
      if (button) {
        button.setAttribute('aria-label', names[selector]);
        button.setAttribute('title', names[selector]);
      }
    });
    var heading = toolbar.querySelector('.ql-header .ql-picker-label');
    if (heading) {
      heading.setAttribute('aria-label', 'Text style: normal, heading or subheading');
      heading.setAttribute('title', 'Text style');
    }
  }

  var label = document.querySelector('label[for="' + textarea.id + '"]');
  if (label) label.addEventListener('click', function () { quill.focus(); });

  // On save the box receives the editor's HTML (empty when nothing is written).
  if (form) {
    form.addEventListener('submit', function () {
      textarea.value = quill.getText().trim() === '' ? '' : quill.getSemanticHTML();
    });
  }
})();
