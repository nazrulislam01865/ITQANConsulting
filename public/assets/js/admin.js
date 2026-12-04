document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.querySelector('.sidebar');
  const sidebarScrollKey = 'itqan-admin-sidebar-scroll-top';

  if (sidebar) {
    const savedScrollTop = Number.parseInt(localStorage.getItem(sidebarScrollKey) || '0', 10);

    if (!Number.isNaN(savedScrollTop) && savedScrollTop > 0) {
      requestAnimationFrame(() => {
        sidebar.scrollTop = savedScrollTop;
      });
    }

    let scrollTimer = null;
    sidebar.addEventListener('scroll', () => {
      if (scrollTimer) {
        window.clearTimeout(scrollTimer);
      }

      scrollTimer = window.setTimeout(() => {
        localStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
      }, 80);
    }, { passive: true });

    sidebar.querySelectorAll('a[href]').forEach((link) => {
      link.addEventListener('click', () => {
        localStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
      });
    });
  }

  document.querySelectorAll('[data-nav-group]').forEach((group) => {
    const toggle = group.querySelector('[data-nav-toggle]');
    if (!toggle) return;

    const storageKey = toggle.dataset.storageKey || `admin-nav-${toggle.textContent.trim().toLowerCase().replace(/\s+/g, '-')}`;
    const savedState = localStorage.getItem(storageKey);

    if (toggle.classList.contains('active')) {
      group.classList.add('open');
      toggle.setAttribute('aria-expanded', 'true');
      localStorage.setItem(storageKey, 'open');
    } else if (savedState !== null) {
      group.classList.toggle('open', savedState === 'open');
      toggle.setAttribute('aria-expanded', savedState === 'open' ? 'true' : 'false');
    }

    toggle.addEventListener('click', () => {
      const isOpen = group.classList.toggle('open');
      toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      localStorage.setItem(storageKey, isOpen ? 'open' : 'closed');

      if (sidebar) {
        localStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
      }
    });
  });

  // Preserve main page scroll for admin action buttons and form submissions.
  // This prevents Add/Edit/Save/Delete actions from sending the admin back to the top.
  const adminMainScrollKey = 'itqan-admin-main-scroll-y';
  const adminMainScrollFlag = 'itqan-admin-restore-main-scroll';

  if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
  }

  const restoreMainScroll = () => {
    if (sessionStorage.getItem(adminMainScrollFlag) !== '1') {
      return;
    }

    const savedScrollY = Number.parseInt(sessionStorage.getItem(adminMainScrollKey) || '0', 10);

    if (!Number.isNaN(savedScrollY) && savedScrollY > 0) {
      window.scrollTo({ top: savedScrollY, behavior: 'auto' });
      window.setTimeout(() => window.scrollTo({ top: savedScrollY, behavior: 'auto' }), 80);
    }

    sessionStorage.removeItem(adminMainScrollFlag);
  };

  const saveMainScroll = () => {
    sessionStorage.setItem(adminMainScrollKey, String(window.scrollY || window.pageYOffset || 0));
    sessionStorage.setItem(adminMainScrollFlag, '1');
  };

  restoreMainScroll();

  document.querySelectorAll('a[href]:not([target])').forEach((link) => {
    link.addEventListener('click', saveMainScroll);
  });

  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', saveMainScroll);
  });



  // Admin idle-session timeout: redirect to login automatically after inactivity.
  const timeoutMeta = document.querySelector('meta[name="admin-session-timeout-seconds"]');
  const expiredUrlMeta = document.querySelector('meta[name="admin-session-expired-url"]');
  const timeoutSeconds = Number.parseInt(timeoutMeta?.getAttribute('content') || '0', 10);
  const expiredUrl = expiredUrlMeta?.getAttribute('content') || '';

  if (timeoutSeconds > 0 && expiredUrl) {
    let timeoutHandle = null;
    const resetSessionTimeout = () => {
      if (timeoutHandle) {
        window.clearTimeout(timeoutHandle);
      }

      timeoutHandle = window.setTimeout(() => {
        sessionStorage.removeItem(adminMainScrollFlag);
        sessionStorage.removeItem(adminMainScrollKey);
        window.location.replace(expiredUrl);
      }, timeoutSeconds * 1000);
    };

    ['click', 'mousemove', 'keydown', 'scroll', 'touchstart'].forEach((eventName) => {
      window.addEventListener(eventName, resetSessionTimeout, { passive: true });
    });

    resetSessionTimeout();
  }


  // Mobile admin sidebar drawer.
  const adminMenuToggle = document.querySelector('[data-admin-menu-toggle]');
  const adminMenuOverlay = document.querySelector('[data-admin-sidebar-close]');
  const adminMobileBreakpoint = window.matchMedia('(max-width: 1000px)');

  const setAdminMobileMenu = (isOpen) => {
    document.body.classList.toggle('admin-mobile-menu-open', isOpen);

    if (adminMenuToggle) {
      adminMenuToggle.classList.toggle('is-open', isOpen);
      adminMenuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      adminMenuToggle.setAttribute('aria-label', isOpen ? 'Close admin menu' : 'Open admin menu');
    }
  };

  if (adminMenuToggle) {
    adminMenuToggle.addEventListener('click', () => {
      setAdminMobileMenu(!document.body.classList.contains('admin-mobile-menu-open'));
    });
  }

  if (adminMenuOverlay) {
    adminMenuOverlay.addEventListener('click', () => setAdminMobileMenu(false));
  }

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      setAdminMobileMenu(false);
    }
  });

  if (sidebar) {
    sidebar.querySelectorAll('a[href]').forEach((link) => {
      link.addEventListener('click', () => {
        if (adminMobileBreakpoint.matches) {
          setAdminMobileMenu(false);
        }
      });
    });
  }

  adminMobileBreakpoint.addEventListener?.('change', (event) => {
    if (!event.matches) {
      setAdminMobileMenu(false);
    }
  });

  document.documentElement.classList.remove('admin-nav-hydrating');

});

// Ask before submitting forms marked with data-confirm="Question?" (used by the new home page items).
document.addEventListener('submit', function (event) {
  var form = event.target;
  if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    event.preventDefault();
  }
});

// Media fields (admin/partials/media-field.blade.php) --------------------------
// Replace / Restore default with a pending state, drag and drop, an instant
// preview of the chosen file, and the same size and type checks as the server.
(function () {
  'use strict';

  function formatSize(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(1).replace(/\.0$/, '') + ' MB';
    return Math.max(1, Math.round(bytes / 1024)) + ' KB';
  }

  function setupMediaField(field) {
    var input = field.querySelector('.media-input');
    var drop = field.querySelector('[data-media-drop]');
    var removeInput = field.querySelector('[data-media-remove]');
    var pending = field.querySelector('[data-media-pending]');
    var chosen = field.querySelector('[data-media-chosen]');
    var chosenPreview = field.querySelector('[data-media-chosen-preview]');
    var chosenName = field.querySelector('[data-media-chosen-name]');
    var errorBox = field.querySelector('[data-media-error]');
    var name = field.dataset.name || 'file';
    var types = (field.dataset.types || '').split(',').filter(Boolean);
    var maxBytes = Number(field.dataset.maxBytes || 0);
    var serverBytes = Number(field.dataset.serverBytes || 0);
    var objectUrl = null;

    if (!input) return;

    function showError(message) {
      errorBox.textContent = message;
      errorBox.hidden = !message;
      if (message) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    }

    function setPending(on) {
      if (!removeInput) return;
      removeInput.value = on ? '1' : '0';
      field.classList.toggle('is-pending', on);
      if (pending) pending.hidden = !on;
    }

    // Hides the new-file preview. Leaves the file input alone, so it is safe to
    // call while showing a newly chosen file.
    function hidePreview() {
      chosen.hidden = true;
      field.classList.remove('has-new-file');
      chosenPreview.textContent = '';
      if (objectUrl) URL.revokeObjectURL(objectUrl);
      objectUrl = null;
    }

    // Drops the chosen file: empties the input and hides the preview.
    function clearChosen() {
      input.value = '';
      hidePreview();
    }

    // Returns a plain-words problem with the file, or '' when it is fine.
    function problemWith(file) {
      var extension = (file.name.split('.').pop() || '').toLowerCase();
      if (types.length && types.indexOf(extension) === -1) {
        return 'The ' + name + ' must be ' + field.dataset.typeSentence + '.';
      }
      if (maxBytes && file.size > maxBytes) {
        return 'The ' + name + ' is too big. Please use a file up to ' + formatSize(maxBytes) + '.';
      }
      if (serverBytes && file.size > serverBytes) {
        return 'The ' + name + ' could not be uploaded. It may be bigger than the server allows (currently '
          + field.dataset.serverLabel + '). Try a smaller file.';
      }
      return '';
    }

    function showChosen(file) {
      hidePreview(); // never clearChosen() here: it would empty the input and nothing would upload
      objectUrl = URL.createObjectURL(file);

      var media = document.createElement(field.dataset.kind === 'audio' ? 'audio' : 'img');
      media.src = objectUrl;
      if (media.tagName === 'AUDIO') {
        media.controls = true;
        media.setAttribute('aria-label', 'New ' + name);
      } else {
        media.alt = 'New ' + name;
      }
      chosenPreview.appendChild(media);
      chosenName.textContent = file.name + ' · ' + formatSize(file.size);
      chosen.hidden = false;
      field.classList.add('has-new-file');
    }

    function handleFiles() {
      var file = input.files && input.files[0];
      if (!file) {
        clearChosen();
        return;
      }

      var problem = problemWith(file);
      if (problem) {
        clearChosen();
        showError(problem);
        return;
      }

      showError('');
      setPending(false); // a new upload always wins over Restore default / Remove
      showChosen(file);
    }

    input.addEventListener('change', handleFiles);

    field.querySelectorAll('[data-media-browse]').forEach(function (button) {
      button.addEventListener('click', function () { input.click(); });
    });

    var clearButton = field.querySelector('[data-media-clear]');
    if (clearButton) {
      clearButton.addEventListener('click', function () {
        clearChosen();
        showError('');
        setPending(true);
        var undo = field.querySelector('[data-media-undo]');
        if (undo) undo.focus();
      });
    }

    var undoButton = field.querySelector('[data-media-undo]');
    if (undoButton) {
      undoButton.addEventListener('click', function () {
        setPending(false);
        if (clearButton) clearButton.focus();
      });
    }

    var unchoose = field.querySelector('[data-media-unchoose]');
    if (unchoose) {
      unchoose.addEventListener('click', function () {
        clearChosen();
        input.focus();
      });
    }

    ['dragenter', 'dragover'].forEach(function (type) {
      drop.addEventListener(type, function (event) {
        event.preventDefault();
        drop.classList.add('is-dragging');
      });
    });
    ['dragleave', 'dragend', 'drop'].forEach(function (type) {
      drop.addEventListener(type, function () { drop.classList.remove('is-dragging'); });
    });
    drop.addEventListener('drop', function (event) {
      event.preventDefault();
      var files = event.dataTransfer && event.dataTransfer.files;
      if (!files || !files.length) return;
      try {
        var transfer = new DataTransfer();
        transfer.items.add(files[0]);
        input.files = transfer.files;
      } catch (error) {
        input.files = files;
      }
      handleFiles();
    });
  }

  document.querySelectorAll('[data-media-field]').forEach(setupMediaField);
})();
