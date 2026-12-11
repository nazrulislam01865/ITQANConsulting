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

    // A redirect that names a place (#item-12, #items-ticker, #stories) wins over the saved position.
    const hashTarget = window.location.hash.length > 1 && document.getElementById(decodeURIComponent(window.location.hash.slice(1)));
    if (hashTarget) {
      sessionStorage.removeItem(adminMainScrollFlag);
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
// Upload (drop zone) and Remove with a pending state, drag and drop, an instant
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

    // Fields with a placeholder show it as soon as Remove is pressed, so the
    // card always matches what the website will show after saving.
    var current = field.querySelector('[data-media-current]');
    var currentImage = field.querySelector('[data-media-image]');

    function showPlaceholder(on) {
      if (!current || !currentImage || !current.dataset.placeholderSrc) return;
      var imageSrc = current.dataset.imageSrc;
      var placeholder = on || !imageSrc;
      currentImage.src = placeholder ? current.dataset.placeholderSrc : imageSrc;
      currentImage.alt = placeholder ? 'Placeholder image' : 'Current ' + name;
      current.classList.toggle('is-empty', placeholder);
      current.querySelectorAll('[data-media-state]').forEach(function (el) {
        el.hidden = el.dataset.mediaState !== (placeholder ? 'placeholder' : 'image');
      });
    }

    function setPending(on) {
      if (!removeInput) return;
      removeInput.value = on ? '1' : '0';
      field.classList.toggle('is-pending', on);
      if (pending) pending.hidden = !on;
      showPlaceholder(on);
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

      // Fields with a fixed shape (data-ratio="1600:1000") refuse another shape, as the server does.
      var ratio = (field.dataset.ratio || '').split(':').map(Number);
      if (ratio.length === 2 && ratio[0] > 0 && ratio[1] > 0 && field.dataset.kind !== 'audio') {
        var probe = new Image();
        var probeUrl = URL.createObjectURL(file);
        probe.onload = function () {
          URL.revokeObjectURL(probeUrl);
          var wanted = ratio[0] / ratio[1];
          if (Math.abs(probe.naturalWidth / probe.naturalHeight - wanted) / wanted > 0.02) {
            clearChosen();
            showError('The ' + name + ' is ' + probe.naturalWidth + ' × ' + probe.naturalHeight + ' px. Please upload one that is '
              + (field.dataset.ratioLabel || ratio[0] + ' × ' + ratio[1] + ' px') + ' so it is not cropped or stretched.');
            return;
          }
          accept(file);
        };
        probe.onerror = function () { URL.revokeObjectURL(probeUrl); accept(file); }; // the server checks it too
        probe.src = probeUrl;
        return;
      }

      accept(file);
    }

    function accept(file) {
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

// Item order (admin/home/landing/items.blade.php) -------------------------------
// Drag a row by its handle, press the arrow keys on the handle, or use the
// Move up / Move down buttons. The new order is saved at once and announced in
// the list's status line; if saving fails the old order is put back.
(function () {
  'use strict';

  var tokenMeta = document.querySelector('meta[name="csrf-token"]');
  var token = tokenMeta ? tokenMeta.getAttribute('content') : '';

  function setupList(list) {
    var group = list.closest('.item-list-group') || list.parentNode;
    var status = group.querySelector('[data-reorder-status]');
    var dragged = null;
    var saving = false;
    var saveAgain = false;
    var savedOrder = ids();
    var statusTimer = null;

    function rows() { return Array.prototype.slice.call(list.querySelectorAll('[data-reorder-item]')); }
    function ids() { return rows().map(function (row) { return Number(row.dataset.id); }); }

    function say(message, kind) {
      if (!status) return;
      window.clearTimeout(statusTimer);
      status.hidden = false;
      status.textContent = message;
      status.classList.toggle('is-error', kind === 'error');
      status.classList.toggle('is-busy', kind === 'busy');
    }

    function nameOf(row) {
      var strong = row.querySelector('strong');
      return strong ? strong.textContent.trim() : 'Item';
    }

    // Position numbers and the first/last arrow buttons follow the rows.
    function refresh() {
      var all = rows();
      all.forEach(function (row, index) {
        var position = row.querySelector('[data-reorder-position]');
        if (position) position.textContent = String(index + 1);
        var up = row.querySelector('[data-reorder-move="up"]');
        var down = row.querySelector('[data-reorder-move="down"]');
        if (up) up.disabled = index === 0;
        if (down) down.disabled = index === all.length - 1;
      });
    }

    function flash(row) {
      row.classList.remove('is-moved');
      void row.offsetWidth; // restart the highlight animation
      row.classList.add('is-moved');
    }

    function restore(order) {
      order.forEach(function (id) {
        var row = list.querySelector('[data-reorder-item][data-id="' + id + '"]');
        if (row) list.appendChild(row);
      });
      refresh();
    }

    function save(movedRow) {
      if (saving) { saveAgain = true; return; }
      var order = ids();
      if (order.join(',') === savedOrder.join(',')) return;

      saving = true;
      say('Saving order…', 'busy');

      fetch(list.dataset.url, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': token
        },
        body: JSON.stringify({ item_type: list.dataset.itemType, ids: order })
      }).then(function (response) {
        // A redirect (to the login page when the session has ended) or an HTML
        // page is never a saved order, even when its status is 200.
        var isJson = (response.headers.get('Content-Type') || '').indexOf('application/json') !== -1;
        if (response.redirected || !isJson) {
          throw new Error('The order could not be saved. Your session may have ended: reload the page and try again.');
        }
        return response.json().then(function (data) {
          if (!response.ok) {
            var expired = response.status === 401 || response.status === 419;
            throw new Error(expired ? 'Your session has ended. Reload the page to sign in again.' : (data.message || 'The order could not be saved. Reload the page and try again.'));
          }
          savedOrder = order;
          var where = movedRow && movedRow.isConnected ? ' “' + nameOf(movedRow) + '” is now ' + (order.indexOf(Number(movedRow.dataset.id)) + 1) + ' of ' + order.length + '.' : '';
          say((data.message || 'Order saved.') + where);
          statusTimer = window.setTimeout(function () { status.hidden = true; }, 6000);
        });
      }).catch(function (error) {
        saveAgain = false;
        restore(savedOrder);
        say(error.message || 'The order could not be saved.', 'error');
      }).then(function () {
        saving = false;
        if (saveAgain) { saveAgain = false; save(movedRow); }
      });
    }

    function move(row, direction) {
      var target = direction === 'up' ? row.previousElementSibling : row.nextElementSibling;
      if (!target) return false;
      list.insertBefore(row, direction === 'up' ? target : target.nextElementSibling);
      refresh();
      flash(row);
      save(row);
      return true;
    }

    // Move up / Move down buttons: focus stays on the moved row.
    list.addEventListener('click', function (event) {
      var button = event.target.closest('[data-reorder-move]');
      if (!button || !list.contains(button)) return;
      var row = button.closest('[data-reorder-item]');
      var direction = button.dataset.reorderMove;
      if (!move(row, direction)) return;
      var same = row.querySelector('[data-reorder-move="' + direction + '"]');
      var other = row.querySelector('[data-reorder-move="' + (direction === 'up' ? 'down' : 'up') + '"]');
      (same && !same.disabled ? same : other).focus();
    });

    // Arrow keys on the handle.
    list.addEventListener('keydown', function (event) {
      var handle = event.target.closest('[data-reorder-handle]');
      if (!handle || (event.key !== 'ArrowUp' && event.key !== 'ArrowDown')) return;
      event.preventDefault();
      if (move(handle.closest('[data-reorder-item]'), event.key === 'ArrowUp' ? 'up' : 'down')) handle.focus();
    });

    // Drag and drop: rows can only be dragged by their handle.
    list.addEventListener('pointerdown', function (event) {
      var handle = event.target.closest('[data-reorder-handle]');
      if (handle) handle.closest('[data-reorder-item]').draggable = true;
    });

    function clearMarks() {
      rows().forEach(function (row) { row.classList.remove('is-drop-before', 'is-drop-after'); });
    }

    list.addEventListener('dragstart', function (event) {
      var row = event.target.closest && event.target.closest('[data-reorder-item]');
      if (!row || !row.draggable) { event.preventDefault(); return; }
      dragged = row;
      row.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', row.dataset.id);
    });

    list.addEventListener('dragover', function (event) {
      if (!dragged) return;
      var row = event.target.closest('[data-reorder-item]');
      if (!row || row === dragged || row.parentNode !== list) return;
      event.preventDefault();
      event.dataTransfer.dropEffect = 'move';
      var box = row.getBoundingClientRect();
      var after = event.clientY > box.top + box.height / 2;
      clearMarks();
      row.classList.add(after ? 'is-drop-after' : 'is-drop-before');
    });

    list.addEventListener('drop', function (event) {
      if (!dragged) return;
      event.preventDefault();
      var row = event.target.closest('[data-reorder-item]');
      if (row && row !== dragged && row.parentNode === list) {
        var after = row.classList.contains('is-drop-after');
        list.insertBefore(dragged, after ? row.nextElementSibling : row);
        refresh();
        flash(dragged);
        save(dragged);
      }
      clearMarks();
    });

    list.addEventListener('dragend', function () {
      if (dragged) {
        dragged.classList.remove('is-dragging');
        dragged.draggable = false;
      }
      dragged = null;
      clearMarks();
    });

    document.addEventListener('pointerup', function () {
      if (!dragged) rows().forEach(function (row) { row.draggable = false; });
    });
  }

  document.querySelectorAll('[data-reorder-list]').forEach(setupList);

  // After a save the page opens at #item-12 / #items-ticker / #stories. The
  // browser jumps there before images above it have loaded, which pushes the
  // row out of view again, so settle on it once the page has fully loaded.
  window.addEventListener('load', function () {
    var id = decodeURIComponent(window.location.hash.slice(1));
    var target = id && document.getElementById(id);
    if (target && /^(item-|items-|story-|link-|group-|items$|stories$|links$)/.test(id)) {
      target.scrollIntoView({ block: 'start', behavior: 'instant' });
    }
  });
})();
