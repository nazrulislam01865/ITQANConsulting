// Translation engine: screen text in the browser. The server already sends the
// page translated; this handles text that JavaScript adds or changes later
// (Livewire, Alpine, fetch). Same rules as the server (ScreenText\Segment and
// HtmlTranslator): spaces collapsed, numbers kept as {n_a}, {n_b}...
(function (config) {
  if (window.trScreenText) return;
  window.trScreenText = true;

  var SKIP = /^(SCRIPT|STYLE|TEXTAREA|PRE|CODE|SVG|MATH|NOSCRIPT|IFRAME)$/;
  var ATTRS = ['placeholder', 'title', 'alt', 'aria-label', 'aria-description', 'data-confirm', 'label'];
  var NUMBER = /\d[\d.,:\/\-]*\d|\d/g;
  var dict = null;
  var done = new WeakMap(); // node -> text we put there, so our own change is not handled again
  var found = new Set();
  var digits = config.digits || null;

  function normalize(text) { return text.replace(/\u00A0/g, ' ').replace(/\s+/g, ' ').trim(); }
  function name(i) { return '{n_' + String.fromCharCode(97 + i) + '}'; }

  function segment(text) {
    text = normalize(text);
    if (!text || !/\p{L}/u.test(text) || text.length > config.maxLength) return null;
    var numbers = [];
    var template = text.replace(NUMBER, function (n) { numbers.push(n); return name(numbers.length - 1); });
    return numbers.length > 26 ? { template: text, numbers: [] } : { template: template, numbers: numbers };
  }

  function local(n) {
    if (!digits) return n;
    return n.replace(/[0-9]/g, function (d) { return digits[+d]; });
  }

  function lookup(text) {
    var s = segment(text);
    if (!s) return null;
    if (config.source) { if (found.size < 50) found.add(s.template); return null; }
    var t = dict && dict[s.template];
    if (t == null) return null;
    s.numbers.forEach(function (n, i) { t = t.split(name(i)).join(local(n)); });
    return t;
  }

  function skipped(el) {
    for (; el && el.nodeType === 1; el = el.parentElement) {
      if (SKIP.test(el.tagName.toUpperCase()) || el.getAttribute('translate') === 'no' || el.hasAttribute('data-no-translate') || el.classList.contains('notranslate') || el.isContentEditable) return true;
    }
    return false;
  }

  function textNode(node) {
    var value = node.nodeValue;
    if (!value || !/\p{L}/u.test(value) || done.get(node) === value || skipped(node.parentElement)) return;
    var t = lookup(value);
    if (t == null) return;
    var lead = value.match(/^\s*/)[0], trail = value.match(/\s*$/)[0];
    var next = lead + t + trail;
    done.set(node, next);
    if (next !== value) node.nodeValue = next;
  }

  function element(el) {
    if (skipped(el)) return;
    var names = ATTRS.slice();
    if (el.tagName === 'INPUT' && /^(submit|button|reset)$/i.test(el.type)) names.push('value');
    names.forEach(function (a) {
      var v = el.getAttribute(a);
      if (!v || !/\p{L}/u.test(v)) return;
      var t = lookup(v);
      if (t != null && t !== v) el.setAttribute(a, t);
    });
  }

  function walk(root) {
    if (root.nodeType === 3) { textNode(root); return; }
    if (root.nodeType !== 1 && root.nodeType !== 9 && root.nodeType !== 11) return;
    if (root.nodeType === 1) { if (skipped(root)) return; element(root); }
    var it = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT);
    for (var n = it.nextNode(); n; n = it.nextNode()) { n.nodeType === 3 ? textNode(n) : element(n); }
  }

  var queued = [];
  var timer = null;
  function schedule(node) {
    queued.push(node);
    if (timer) return;
    timer = (window.requestAnimationFrame || setTimeout)(function () {
      timer = null;
      var nodes = queued; queued = [];
      nodes.forEach(function (n) { if (n.isConnected) walk(n); });
      report();
    });
  }

  var reportTimer = null;
  function report() {
    if (!config.source || !config.discoverUrl || !found.size || reportTimer) return;
    reportTimer = setTimeout(function () {
      reportTimer = null;
      var texts = Array.from(found).slice(0, 50); found.clear();
      var token = document.querySelector('meta[name="csrf-token"]');
      fetch(config.discoverUrl, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token ? token.content : '' },
        body: JSON.stringify({ texts: texts })
      }).catch(function () {});
    }, 3000);
  }

  function start() {
    new MutationObserver(function (records) {
      records.forEach(function (r) {
        if (r.type === 'childList') r.addedNodes.forEach(schedule);
        else if (r.type === 'characterData') schedule(r.target);
        else if (r.type === 'attributes') schedule(r.target);
      });
    }).observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS.concat(['value']) });
    if (config.source) walk(document.body);
  }

  if (config.source) { start(); return; }

  var key = 'tr-dict:' + config.locale;
  try { var saved = JSON.parse(localStorage.getItem(key) || 'null'); if (saved && saved.url === config.dictionaryUrl) dict = saved.entries; } catch (e) {}
  if (dict) { start(); walk(document.body); return; }

  fetch(config.dictionaryUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
    .then(function (r) { return r.ok ? r.json() : null; })
    .then(function (data) {
      if (!data) return;
      dict = data.entries || {};
      try { localStorage.setItem(key, JSON.stringify({ url: config.dictionaryUrl, entries: dict })); } catch (e) {}
      start();
      walk(document.body);
    })
    .catch(function () {});
})(window.trScreenTextConfig || {});
