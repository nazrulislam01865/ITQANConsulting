/*
 * ITQAN site: small interactive parts of the public pages.
 * Each block only runs when its section is on the page.
 */
(function () {
  'use strict';

  document.documentElement.classList.add('js');

  // Numbers in the page language's own digits (Bangla ০-৯; others 0-9),
  // matching App\Support\LocalDigits on the server.
  var PAGE_DIGITS = { bn: '০১২৩৪৫৬৭৮৯' }[(document.documentElement.lang || '').toLowerCase()] || null;
  function localDigits(value) {
    var text = String(value);
    return PAGE_DIGITS ? text.replace(/[0-9]/g, function (d) { return PAGE_DIGITS.charAt(Number(d)); }) : text;
  }

  // Clean address bar --------------------------------------------------------
  // Section links (#services, #contact...) still jump to their section, but the
  // #name is taken off the address afterwards, so it reads itqanconsulting.com/.
  var cleanAddress = function () {
    if (!window.location.hash || !window.history.replaceState) return;
    window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
  };
  // Wait for the smooth scroll to finish first; changing the address mid-scroll stops it.
  window.addEventListener('hashchange', function () { window.setTimeout(cleanAddress, 1200); });
  // Arriving with a #name (from another page or a shared link): let the
  // browser scroll to it first, then tidy the address.
  if (window.location.hash) {
    window.addEventListener('load', function () { window.setTimeout(cleanAddress, 400); });
  }

  // Mobile menu ------------------------------------------------------------
  var menuButton = document.querySelector('[data-menu-toggle]');
  var menu = document.querySelector('[data-menu]');

  // The panel slides in; on close it plays a short exit before it hides.
  function setMenu(open) {
    menuButton.setAttribute('aria-expanded', String(open));
    if (open) {
      menu.classList.remove('closing');
      menu.classList.add('open');
      return;
    }
    if (!menu.classList.contains('open')) return;
    var animated = getComputedStyle(menu).position === 'absolute' && !reduceMotionNow();
    if (!animated) { menu.classList.remove('open'); return; }
    menu.classList.add('closing');
    menu.addEventListener('animationend', function done(event) {
      if (event.target !== menu) return;
      menu.removeEventListener('animationend', done);
      if (menuButton.getAttribute('aria-expanded') === 'false') menu.classList.remove('open');
      menu.classList.remove('closing');
    });
  }

  function reduceMotionNow() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  if (menuButton && menu) {
    menuButton.addEventListener('click', function () {
      setMenu(menuButton.getAttribute('aria-expanded') !== 'true');
    });
    menu.addEventListener('click', function (event) {
      if (event.target.closest('a')) setMenu(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        menuButton.focus();
      }
    });
  }

  // Small dropdowns (the language button) ----------------------------------
  // A disclosure button: Enter or Space opens it, Arrow Down moves into the
  // list, Escape or clicking elsewhere closes it.
  document.querySelectorAll('[data-dropdown]').forEach(function (dropdown) {
    var toggle = dropdown.querySelector('[data-dropdown-toggle]');
    var items = Array.prototype.slice.call(dropdown.querySelectorAll('[data-dropdown-item]'));
    var isOpen = function () { return toggle.getAttribute('aria-expanded') === 'true'; };
    var setOpen = function (open) {
      toggle.setAttribute('aria-expanded', String(open));
      dropdown.classList.toggle('open', open);
    };

    toggle.addEventListener('click', function () { setOpen(!isOpen()); });
    toggle.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown' && items.length) {
        event.preventDefault();
        setOpen(true);
        items[0].focus();
      }
    });
    dropdown.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && isOpen()) {
        event.stopPropagation();
        setOpen(false);
        toggle.focus();
      }
    });
    dropdown.addEventListener('focusout', function (event) {
      if (!dropdown.contains(event.relatedTarget)) setOpen(false);
    });
    document.addEventListener('click', function (event) {
      if (isOpen() && !dropdown.contains(event.target)) setOpen(false);
    });
    items.forEach(function (item) {
      item.addEventListener('click', function (event) {
        // The language already shown: picking it just closes the list
        if (item.getAttribute('href') === '#') event.preventDefault();
        setOpen(false);
        toggle.focus();
      });
    });
  });

  // Header: the top row slides away once the page scrolls, and the section
  // link of the part in view gets the blue underline -------------------------
  var header = document.querySelector('[data-header]');
  if (header) {
    // Two thresholds so a small bounce near the top (phones) does not make
    // the top row slide in and out over and over.
    var compact = false;
    var updateHeader = function () {
      var menuOpen = menuButton && menuButton.getAttribute('aria-expanded') === 'true';
      var y = window.scrollY;
      if (menuOpen) compact = false;
      else if (!compact && y > 64) compact = true;
      else if (compact && y < 8) compact = false;
      header.classList.toggle('is-compact', compact);
    };
    window.addEventListener('scroll', updateHeader, { passive: true });
    if (menuButton) menuButton.addEventListener('click', updateHeader);
    updateHeader();
  }

  var sectionNav = document.querySelector('[data-section-nav]');
  if (sectionNav) {
    var sectionLinks = Array.prototype.slice.call(sectionNav.querySelectorAll('a')).map(function (link) {
      var hash = (link.getAttribute('href') || '').split('#')[1];
      var target = hash ? document.getElementById(hash) : null;
      return target ? { link: link, target: target } : null;
    }).filter(Boolean).sort(function (a, b) {
      // Page order, whatever order the menu lists them in
      return a.target.compareDocumentPosition(b.target) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
    });

    var motionOkNow = function () { return !window.matchMedia('(prefers-reduced-motion: reduce)').matches; };

    // The row is left alone while a finger is on it (and a moment after),
    // so it never pulls against a swipe.
    var touchingUntil = 0;
    var holdRow = function () { touchingUntil = Date.now() + 1500; };
    ['touchstart', 'touchmove', 'pointerdown', 'wheel'].forEach(function (type) {
      sectionNav.addEventListener(type, holdRow, { passive: true });
    });
    sectionNav.addEventListener('touchend', holdRow, { passive: true });

    // The row scrolls sideways with a finger (native), and with a mouse: drag it,
    // or turn the wheel. The edges fade where more links are hidden.
    // Position measured from where the row starts: the left in English, the right in Arabic (where scrollLeft counts down from 0)
    var rtlRow = function () { return getComputedStyle(sectionNav).direction === 'rtl'; };
    var rowPos = function () { return rtlRow() ? -sectionNav.scrollLeft : sectionNav.scrollLeft; };
    var dragStart = null;
    var dragMoved = false;
    var skipClick = false;
    sectionNav.addEventListener('pointerdown', function (event) {
      if (event.pointerType !== 'mouse' || event.button !== 0) return;
      dragStart = { x: event.clientX, left: sectionNav.scrollLeft };
      dragMoved = false;
    });
    window.addEventListener('pointermove', function (event) {
      if (!dragStart) return;
      var dx = event.clientX - dragStart.x;
      if (!dragMoved && Math.abs(dx) > 4) {
        dragMoved = true;
        sectionNav.classList.add('is-dragging');
      }
      if (dragMoved) sectionNav.scrollLeft = dragStart.left - dx;
    });
    var endDrag = function () {
      if (!dragStart) return;
      skipClick = dragMoved;
      dragStart = null;
      sectionNav.classList.remove('is-dragging');
    };
    window.addEventListener('pointerup', endDrag);
    window.addEventListener('pointercancel', endDrag);
    // A drag must not count as a tap on the link under the mouse
    sectionNav.addEventListener('click', function (event) {
      if (!skipClick) return;
      skipClick = false;
      event.preventDefault();
      event.stopPropagation();
    }, true);
    sectionNav.addEventListener('dragstart', function (event) { event.preventDefault(); });
    sectionNav.addEventListener('wheel', function (event) {
      var max = sectionNav.scrollWidth - sectionNav.clientWidth;
      if (max <= 0 || Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;
      var next = rowPos() + event.deltaY;
      // At either end, the wheel goes back to scrolling the page
      if (next < 0 && rowPos() <= 0) return;
      if (next > max && rowPos() >= max - 1) return;
      sectionNav.scrollLeft = rtlRow() ? -next : next;
      event.preventDefault();
    }, { passive: false });

    var updateRowFade = function () {
      var max = sectionNav.scrollWidth - sectionNav.clientWidth;
      sectionNav.style.setProperty('--fade-l', max > 0 && rowPos() > 2 ? '28px' : '0px');
      sectionNav.style.setProperty('--fade-r', max > 0 && rowPos() < max - 2 ? '28px' : '0px');
    };
    sectionNav.addEventListener('scroll', updateRowFade, { passive: true });
    window.addEventListener('resize', updateRowFade);
    updateRowFade();

    // Brings the active link into view only when it is cut off, and only once.
    var revealInRow = function (link) {
      if (Date.now() < touchingUntil || sectionNav.scrollWidth <= sectionNav.clientWidth) return;
      var row = sectionNav.getBoundingClientRect();
      var box = link.getBoundingClientRect();
      if (box.left >= row.left + 8 && box.right <= row.right - 8) return;
      // Measured on screen, so it is the same in both writing directions
      var shift = (box.left + box.width / 2) - (row.left + row.width / 2);
      sectionNav.scrollTo({ left: sectionNav.scrollLeft + shift, behavior: motionOkNow() ? 'smooth' : 'auto' });
    };

    var activeLink = null;
    var setActive = function (link) {
      if (link === activeLink) return;
      if (activeLink) { activeLink.classList.remove('is-active'); activeLink.removeAttribute('aria-current'); }
      activeLink = link;
      if (!link) return;
      link.classList.add('is-active');
      link.setAttribute('aria-current', 'location');
    };

    // After a link is tapped, the page glides past other sections on its way.
    // Keep the tapped link underlined until the glide stops, instead of the
    // underline (and the row) jumping through every section in between.
    var lockedTo = null;
    var lockedTarget = null;
    var unlockTimer = null;
    sectionLinks.forEach(function (entry) {
      entry.link.addEventListener('click', function () {
        lockedTo = entry.link;
        lockedTarget = entry.target;
        setActive(entry.link);
        clearTimeout(unlockTimer);
        unlockTimer = setTimeout(function () { lockedTo = null; updateActive(); }, 2500);
      });
    });

    // The active section is the last one whose top has passed a line a third
    // of the way down the screen; none before the first section is reached.
    var updateActive = function () {
      if (lockedTo) {
        // Still gliding: wait until the section is reached, or scrolling has stopped for a while
        var arrived = Math.abs(lockedTarget.getBoundingClientRect().top) < 140;
        clearTimeout(unlockTimer);
        if (!arrived) {
          unlockTimer = setTimeout(function () { lockedTo = null; updateActive(); }, 700);
          return;
        }
        lockedTo = null;
      }
      var line = window.innerHeight / 3;
      var current = null;
      sectionLinks.forEach(function (entry) {
        if (entry.target.getBoundingClientRect().top <= line) current = entry;
      });
      if (current && current.target.getBoundingClientRect().bottom < 0) current = null;
      setActive(current ? current.link : null);
      if (activeLink) revealInRow(activeLink);
    };
    var ticking = false;
    window.addEventListener('scroll', function () {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () { ticking = false; updateActive(); });
    }, { passive: true });
    window.addEventListener('resize', updateActive);
    updateActive();
  }

  // Fold-out details ------------------------------------------------------
  // Card details (services, selected work) open as a panel over the card;
  // here they get a closing animation and close with Escape. Other details
  // (FAQ, AI uses, product features) open and close with a smooth height change.
  var motionOk = function () { return !window.matchMedia('(prefers-reduced-motion: reduce)').matches; };

  document.querySelectorAll('details').forEach(function (details) {
    var summary = details.querySelector('summary');
    if (!summary) return;
    var isCard = details.classList.contains('card-detail');
    var running = null;
    var shutting = false;

    function closeCard() {
      if (!motionOk()) { details.open = false; return; }
      details.classList.add('is-closing');
      details.addEventListener('animationend', function done(event) {
        if (event.target !== details) return;
        details.removeEventListener('animationend', done);
        details.classList.remove('is-closing');
        details.open = false;
      });
    }

    function animateHeight(open) {
      var start = details.offsetHeight;
      if (running) running.cancel();
      shutting = !open;
      details.classList.toggle('is-shutting', !open);
      // Measure the end height, then keep the details open while it animates.
      details.open = open;
      var end = details.offsetHeight;
      details.open = true;
      details.style.overflow = 'hidden';
      running = details.animate({ height: [start + 'px', end + 'px'] }, { duration: 320, easing: 'cubic-bezier(.22, 1, .36, 1)' });
      running.onfinish = function () {
        running = null;
        shutting = false;
        details.classList.remove('is-shutting');
        details.style.overflow = '';
        details.open = open;
      };
    }

    summary.addEventListener('click', function (event) {
      if (isCard) {
        if (details.open) { event.preventDefault(); closeCard(); }
        return;
      }
      if (!motionOk()) return;
      event.preventDefault();
      animateHeight(!details.open || shutting);
    });

    if (isCard) {
      // Opening one card must not move the others in its row: they keep the height
      // they have now while it grows, and go back to equal heights once all are closed.
      var grid = details.closest('.services');
      if (grid) {
        summary.addEventListener('click', function () {
          if (details.open) return;
          grid.querySelectorAll(':scope > .service').forEach(function (c) { c.style.minHeight = c.offsetHeight + 'px'; });
          grid.classList.add('has-open');
        });
        details.addEventListener('toggle', function () {
          if (details.open || grid.querySelector('details.card-detail[open]')) return;
          grid.classList.remove('has-open');
          grid.querySelectorAll(':scope > .service').forEach(function (c) { c.style.minHeight = ''; });
        });
      }
    }

    if (isCard) {
      // Only one case study open at a time, and an open one closes by itself
      // once its card scrolls out of view, so it is closed when you come back.
      details.addEventListener('toggle', function () {
        if (!details.open) return;
        document.querySelectorAll('details.card-detail[open]').forEach(function (other) {
          if (other !== details) other.open = false;
        });
      });
      if ('IntersectionObserver' in window) {
        var card = details.closest('article') || details.parentElement;
        new IntersectionObserver(function (entries) {
          if (!entries[0].isIntersecting && details.open) {
            details.classList.remove('is-closing');
            details.open = false;
          }
        }).observe(card);
      }
      details.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && details.open) {
          event.stopPropagation();
          closeCard();
          summary.focus();
        }
      });
    }
  });

  // Pick-one groups (clarity check, testimonials) --------------------------
  // Buttons with aria-pressed show the matching panel and hide the others.
  function setupPicker(root, buttonAttr, panelAttr) {
    var buttons = Array.prototype.slice.call(root.querySelectorAll('[' + buttonAttr + ']'));
    var panels = Array.prototype.slice.call(root.querySelectorAll('[' + panelAttr + ']'));

    function show(id) {
      buttons.forEach(function (button) {
        button.setAttribute('aria-pressed', String(button.getAttribute(buttonAttr) === id));
      });
      panels.forEach(function (panel) {
        panel.hidden = panel.getAttribute(panelAttr) !== id;
      });
    }

    buttons.forEach(function (button) {
      button.addEventListener('click', function () { show(button.getAttribute(buttonAttr)); });
    });

    return {
      step: function (direction) {
        var current = buttons.findIndex(function (b) { return b.getAttribute('aria-pressed') === 'true'; });
        var next = (current + direction + buttons.length) % buttons.length;
        show(buttons[next].getAttribute(buttonAttr));
      }
    };
  }

  document.querySelectorAll('[data-clarity]').forEach(function (root) {
    setupPicker(root, 'data-clarity-option', 'data-clarity-answer');
  });

  // Testimonials: one sliding track, like the prototype. Choosing a story
  // scrolls the track to it; scrolling the track updates the chosen button.
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  // +1 in English, -1 in right-to-left pages (where a scroll row counts from 0 down to a negative number)
  function inlineSign(el) { return getComputedStyle(el).direction === 'rtl' ? -1 : 1; }

  document.querySelectorAll('[data-stories]').forEach(function (root) {
    var track = root.querySelector('[data-story-track]');
    var stories = Array.prototype.slice.call(root.querySelectorAll('[data-story]'));
    var choices = Array.prototype.slice.call(root.querySelectorAll('[data-story-choice]'));
    if (!track || !stories.length) return;

    function current() {
      return Math.round(Math.abs(track.scrollLeft) / track.clientWidth);
    }

    // While a button-driven scroll is running, the track passes over other
    // stories; ignore those until it reaches the chosen one.
    var target = null;

    function position() {
      return target !== null ? target : current();
    }

    function show(index) {
      var next = (index + stories.length) % stories.length;
      target = next;
      markChoice(next);
      track.scrollTo({ left: inlineSign(track) * next * track.clientWidth, behavior: reduceMotion.matches ? 'auto' : 'smooth' });
    }

    function updateChoices() {
      var now = current();
      if (target !== null) {
        if (now !== target) return;
        target = null;
      }
      markChoice(now);
    }

    var choiceRow = root.querySelector('.story-choices');
    var lastActive = 0;

    function markChoice(active) {
      choices.forEach(function (button, index) {
        button.setAttribute('aria-pressed', String(index === active));
      });
      if (active !== lastActive) revealChoice(active);
      lastActive = active;
    }

    // On phones the choices are one swipeable row: keep the chosen one in view
    // (scrolls the row only, never the page).
    function revealChoice(index) {
      var button = choices[index];
      if (!choiceRow || !button || choiceRow.scrollWidth <= choiceRow.clientWidth) return;
      var rowBox = choiceRow.getBoundingClientRect();
      var box = button.getBoundingClientRect();
      if (box.left >= rowBox.left && box.right <= rowBox.right) return;
      choiceRow.scrollTo({
        left: choiceRow.scrollLeft + box.left - rowBox.left - 18,
        behavior: reduceMotion.matches ? 'auto' : 'smooth'
      });
    }

    track.addEventListener('scroll', updateChoices, { passive: true });
    ['pointerdown', 'wheel', 'touchstart'].forEach(function (name) {
      track.addEventListener(name, function () { target = null; }, { passive: true });
    });
    track.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        show(position() + (event.key === 'ArrowRight' ? 1 : -1));
      }
    });
    choices.forEach(function (button, index) {
      button.addEventListener('click', function () { show(index); });
    });

    var prev = root.querySelector('[data-story-prev]');
    var next = root.querySelector('[data-story-next]');
    if (prev) prev.addEventListener('click', function () { show(position() - 1); });
    if (next) next.addEventListener('click', function () { show(position() + 1); });
  });

  // Carousels: arrow buttons scroll a track by one card -------------------
  // Previous is switched off on the first card and Next on the last one
  // (aria-disabled, so the button keeps keyboard focus).
  function trackGap(track) {
    var gap = parseFloat(getComputedStyle(track).columnGap);
    return isNaN(gap) ? 16 : gap;
  }

  function scrollTrack(track, direction) {
    var card = track.querySelector(':scope > :not([hidden])');
    var step = card ? card.getBoundingClientRect().width + trackGap(track) : track.clientWidth * 0.8;
    track.scrollBy({ left: inlineSign(track) * direction * step, behavior: reduceMotion.matches ? 'auto' : 'smooth' });
  }

  function setDisabled(button, off) {
    if (!button) return;
    button.setAttribute('aria-disabled', String(off));
  }

  var carouselIds = [];
  document.querySelectorAll('[data-carousel-prev], [data-carousel-next]').forEach(function (button) {
    var id = button.getAttribute('data-carousel-prev') || button.getAttribute('data-carousel-next');
    if (carouselIds.indexOf(id) === -1) carouselIds.push(id);
  });

  carouselIds.forEach(function (id) {
    var track = document.getElementById(id);
    if (!track) return;
    var prev = document.querySelector('[data-carousel-prev="' + id + '"]');
    var next = document.querySelector('[data-carousel-next="' + id + '"]');

    function update() {
      var max = track.scrollWidth - track.clientWidth;
      var from = inlineSign(track) * track.scrollLeft;
      setDisabled(prev, from <= 2);
      setDisabled(next, from >= max - 2);
    }

    [[prev, -1], [next, 1]].forEach(function (pair) {
      if (!pair[0]) return;
      pair[0].addEventListener('click', function () {
        if (pair[0].getAttribute('aria-disabled') === 'true') return;
        scrollTrack(track, pair[1]);
      });
    });

    track.addEventListener('scroll', update, { passive: true });
    track.addEventListener('carousel:update', update);
    window.addEventListener('resize', update);
    update();
  });

  // Capability filters -----------------------------------------------------
  document.querySelectorAll('[data-capabilities]').forEach(function (root) {
    var filters = root.querySelectorAll('[data-capability-filter]');
    var cards = root.querySelectorAll('[data-capability]');

    filters.forEach(function (button) {
      button.addEventListener('click', function () {
        var value = button.getAttribute('data-capability-filter');
        filters.forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
        cards.forEach(function (card) {
          card.hidden = value !== 'all' && card.getAttribute('data-capability') !== value;
        });
        var track = root.querySelector('.capability-grid');
        if (track) {
          track.scrollTo({ left: 0 });
          track.dispatchEvent(new Event('carousel:update'));
        }
      });
    });
  });

  // Scroll reveal for sections --------------------------------------------
  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });

    document.querySelectorAll('main > section .wrap').forEach(function (el) {
      el.classList.add('reveal');
      observer.observe(el);
    });

    // "What you can expect from us" plays again each time it scrolls back into view,
    // so this one is not unobserved: it leaves .visible when it goes off screen.
    var repeatObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        entry.target.classList.toggle('visible', entry.isIntersecting);
      });
    }, { threshold: 0.08 });

    document.querySelectorAll('.about-principles').forEach(function (el) {
      el.classList.add('reveal');
      repeatObserver.observe(el);
    });
  }

  // About: journey timeline controls and the number count-up -----------------
  var aboutReduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  var timeline = document.querySelector('[data-timeline]');

  if (timeline) {
    var tlWindow = timeline.querySelector('[data-timeline-window]');
    var tlItems = Array.prototype.slice.call(tlWindow.querySelectorAll('li'));
    var tlPrev = timeline.querySelector('[data-timeline-prev]');
    var tlNext = timeline.querySelector('[data-timeline-next]');
    var tlPosition = timeline.querySelector('[data-timeline-position]');

    var syncTimeline = function () {
      var max = Math.max(0, tlWindow.scrollHeight - tlWindow.clientHeight);
      var top = tlWindow.getBoundingClientRect().top;
      var atEnd = tlWindow.scrollTop >= max - 2;
      var active = atEnd ? tlItems[tlItems.length - 1] : tlItems.find(function (item) {
        return item.getBoundingClientRect().bottom > top + 30;
      });

      tlPrev.disabled = tlWindow.scrollTop <= 2;
      tlNext.disabled = atEnd;
      tlPosition.value = localDigits((tlItems.indexOf(active) + 1) + ' / ' + tlItems.length);
      tlItems.forEach(function (item) { item.classList.toggle('active', item === active); });
    };
    var stepTimeline = function (direction) {
      tlWindow.scrollBy({ top: direction * Math.max(100, tlWindow.clientHeight * 0.65), behavior: aboutReduced.matches ? 'auto' : 'smooth' });
    };

    tlPrev.addEventListener('click', function () { stepTimeline(-1); });
    tlNext.addEventListener('click', function () { stepTimeline(1); });
    tlWindow.addEventListener('scroll', syncTimeline, { passive: true });
    if ('ResizeObserver' in window) new ResizeObserver(syncTimeline).observe(tlWindow);
    syncTimeline();
  }

  if (!aboutReduced.matches && 'IntersectionObserver' in window) {
    var countObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        countObserver.unobserve(entry.target);
        var el = entry.target;
        var end = Number(el.getAttribute('data-count'));
        var suffix = el.getAttribute('data-suffix') || '';
        var start = performance.now();
        var frame = function (now) {
          var time = Math.min(1, (now - start) / 650);
          el.textContent = localDigits(Math.round(end * (1 - Math.pow(1 - time, 3)))) + suffix;
          if (time < 1) requestAnimationFrame(frame);
        };
        requestAnimationFrame(frame);
      });
    }, { threshold: 0.6 });

    document.querySelectorAll('[data-count]').forEach(function (el) { countObserver.observe(el); });
  }

  // Reduced motion and the hero video ---------------------------------------
  // Like the prototype: the video file loads only when the hero is visible,
  // and everything pauses when the visitor's system asks for less motion.
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  var heroVideo = document.querySelector('[data-hero-video]');
  var heroVisible = false;

  function updateHeroVideo() {
    if (!heroVideo) return;
    var paused = reduceMotion.matches || document.hidden || !heroVisible;
    if (paused) {
      heroVideo.pause();
      return;
    }
    // Always silent: muted in the HTML, and again here in case a browser ignores it
    heroVideo.muted = true;
    heroVideo.defaultMuted = true;
    heroVideo.volume = 0;
    if (!heroVideo.getAttribute('src')) heroVideo.setAttribute('src', heroVideo.getAttribute('data-src'));
    var playing = heroVideo.play();
    if (playing && playing.catch) playing.catch(function () {});
  }

  // The video fades in on its first frame; no still picture is shown before it.
  if (heroVideo) {
    var showVideo = function () { heroVideo.classList.add('is-ready'); };
    if (heroVideo.readyState >= 2) showVideo();
    else heroVideo.addEventListener('loadeddata', showVideo, { once: true });
  }

  function setMotion() {
    document.documentElement.classList.toggle('motion-off', reduceMotion.matches);
    updateHeroVideo();
  }

  if (heroVideo && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      heroVisible = entries[0].isIntersecting;
      updateHeroVideo();
    }).observe(heroVideo);
    document.addEventListener('visibilitychange', updateHeroVideo);
  }

  setMotion();
  if (reduceMotion.addEventListener) reduceMotion.addEventListener('change', setMotion);

  // "Hear how to say ITQAN" button next to the logo ------------------------
  // One Audio object, created on the first click. Click again to stop.
  var sayButton = document.querySelector('[data-pronunciation]');
  if (sayButton && 'Audio' in window) {
    var sayStatus = document.querySelector('[data-pronunciation-status]');
    var sayAudio = null;

    var showSayState = function () {
      var playing = !!sayAudio && !sayAudio.paused && !sayAudio.ended;
      sayButton.classList.toggle('is-playing', playing);
      sayButton.setAttribute('aria-pressed', String(playing));
      // Words in the page's language, from the button's data-say-* attributes
      sayButton.setAttribute('aria-label', playing ? (sayButton.getAttribute('data-say-stop') || 'Stop pronunciation') : (sayButton.getAttribute('data-say-play') || 'Hear how to say ITQAN'));
    };

    sayButton.hidden = false;
    sayButton.addEventListener('click', function () {
      if (sayStatus) sayStatus.textContent = '';
      if (!sayAudio) {
        sayAudio = new Audio(sayButton.getAttribute('data-pronunciation'));
        ['play', 'pause', 'ended'].forEach(function (name) {
          sayAudio.addEventListener(name, showSayState);
        });
      }
      if (!sayAudio.paused) {
        sayAudio.pause();
        return;
      }
      sayAudio.currentTime = 0;
      var started = sayAudio.play();
      if (started && started.catch) {
        started.catch(function (error) {
          if (error.name === 'AbortError' || !sayStatus) return;
          sayStatus.textContent = sayButton.getAttribute('data-say-failed') || 'Audio could not play. ITQAN is pronounced it-kahn.';
        });
      }
    });
  }

  // Back to top button -----------------------------------------------------
  var backToTop = document.querySelector('[data-back-to-top]');
  // Shows after the visitor scrolls down, and hides while the footer's own
  // "Back to top" link is on screen so there are not two at once.
  if (backToTop) {
    var footerTopLink = document.querySelector('[data-footer-top]');
    var footerLinkVisible = false;
    var toggleBackToTop = function () {
      backToTop.classList.toggle('is-visible', window.scrollY >= 700 && !footerLinkVisible);
    };
    window.addEventListener('scroll', toggleBackToTop, { passive: true });
    if (footerTopLink && 'IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        footerLinkVisible = entries[0].isIntersecting;
        toggleBackToTop();
      }).observe(footerTopLink);
    }
    toggleBackToTop();
  }
})();

// Insights: category filter and search ---------------------------------------
(function () {
  'use strict';

  var root = document.querySelector('[data-insights]');
  if (!root) return;

  var filters = root.querySelectorAll('[data-insight-filter]');
  var search = root.querySelector('[data-insight-search]');
  var count = root.querySelector('[data-insight-count]');
  var cards = root.querySelectorAll('[data-category]');
  var category = 'all';

  function update() {
    var term = search ? search.value.trim().toLowerCase() : '';
    var shown = 0;

    cards.forEach(function (card) {
      var visible = (category === 'all' || card.getAttribute('data-category') === category)
        && (term === '' || card.getAttribute('data-search').indexOf(term) !== -1);
      card.hidden = !visible;
      if (visible) shown += 1;
    });

    if (count) {
      count.textContent = localDigits(shown) + ' ' + (shown === 1 ? count.dataset.singular : count.dataset.plural);
    }
  }

  filters.forEach(function (button) {
    button.addEventListener('click', function () {
      category = button.getAttribute('data-insight-filter');
      filters.forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
      update();
    });
  });

  if (search) search.addEventListener('input', update);
})();

/* Enquiry form, keyboard only:
   - Arrow Down / Arrow Up move to the next / previous field. In the message
     box they first move between its lines and only leave it from the last
     (or first) line. A drop-down is opened with Space or Alt+Arrow Down,
     and its list then takes the arrows as usual.
   - Enter in a one-line field moves to the next field instead of sending
     the form early.
   - Tab and Shift+Tab work as usual; Enter on the button (or Ctrl+Enter
     anywhere) sends it. */
(function () {
  var form = document.getElementById('enquiry-form');
  if (!form) return;

  function fields() {
    return Array.prototype.filter.call(form.elements, function (el) {
      return !el.disabled && el.type !== 'hidden' && el.offsetParent !== null
        && /^(INPUT|SELECT|TEXTAREA|BUTTON)$/.test(el.tagName);
    });
  }

  function move(field, step) {
    var list = fields();
    var target = list[list.indexOf(field) + step];
    if (!target) return false;
    target.focus();
    // Put the cursor at the end of the text so typing carries on naturally
    if (/^(INPUT|TEXTAREA)$/.test(target.tagName)) {
      // Some input types (email, number) do not allow this; skip them quietly
      try { var end = target.value.length; target.setSelectionRange(end, end); } catch (e) {}
    }
    return true;
  }

  form.addEventListener('keydown', function (event) {
    var field = event.target;
    if (event.isComposing || event.altKey || event.shiftKey) return;

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      if (event.ctrlKey || event.metaKey) return;
      if (field.tagName === 'INPUT' && /^(radio|range|number|date|time|datetime-local|month|week)$/.test(field.type)) return;

      var down = event.key === 'ArrowDown';
      if (field.tagName === 'TEXTAREA') {
        var value = field.value;
        var pos = down ? field.selectionEnd : field.selectionStart;
        var onEdgeLine = down ? value.indexOf('\n', pos) === -1 : value.lastIndexOf('\n', pos - 1) === -1;
        if (!onEdgeLine) return;
      }

      if (move(field, down ? 1 : -1)) event.preventDefault();
      return;
    }

    if (event.key !== 'Enter') return;

    if (event.ctrlKey || event.metaKey) {
      event.preventDefault();
      form.requestSubmit ? form.requestSubmit() : form.submit();
      return;
    }

    if (field.tagName !== 'INPUT' || field.type === 'submit') return;
    if (move(field, 1)) event.preventDefault();
  });
})();
