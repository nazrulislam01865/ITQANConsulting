@once
<script>
// Translation tabs, language tabs and status filters change only the page content,
// in place, instead of reloading the whole screen (no flash, the menu stays still).
// Any problem falls back to a normal page load.
(() => {
  if (window.trSwapReady) return;
  window.trSwapReady = true;

  const SELECTOR = '.tr-tabs a, .tr-langs a, .tr-filters a';
  // The part of the page that is swapped: config translation.admin.content_selector,
  // else the engine's own wrapper (.tr-content), else a layout's .content.
  const CONTENT = [@json((string) config('translation.admin.content_selector', '.tr-content')), '.tr-content', '.content'].filter(Boolean);
  // Menu whose counts are refreshed after a swap (config translation.admin.menu_selector); null = none.
  const MENU = @json(config('translation.admin.menu_selector'));
  const find = (root) => { for (const s of CONTENT) { const el = root.querySelector(s); if (el) return [el, s]; } return [null, null]; };
  let busy = null;

  // Scripts inside the new content (e.g. the glossary check) must run again.
  const runScripts = (root) => {
    root.querySelectorAll('script').forEach((old) => {
      const script = document.createElement('script');
      [...old.attributes].forEach((a) => script.setAttribute(a.name, a.value));
      script.textContent = old.textContent;
      old.replaceWith(script);
    });
  };

  const swap = async (url, link, push) => {
    const [content, contentSelector] = find(document);
    if (!content) { window.location.href = url; return; }

    busy?.abort();
    busy = new AbortController();
    // Keep the bar that was clicked at the same place on the screen.
    const anchor = link?.closest('.tr-tabs, .tr-langs, .tr-filters');
    const anchorClass = anchor ? '.' + [...anchor.classList].find((c) => c.startsWith('tr-')) : null;
    const anchorTop = anchor ? anchor.getBoundingClientRect().top : null;
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(url, { credentials: 'same-origin', signal: busy.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!response.ok || response.redirected) throw new Error('reload');
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const next = page.querySelector(contentSelector);
      if (!next) throw new Error('reload');

      content.innerHTML = next.innerHTML;
      document.title = page.title;
      // Waiting counts in the left menu stay up to date.
      const menu = MENU ? document.querySelector(MENU) : null;
      const nextMenu = MENU ? page.querySelector(MENU) : null;
      if (menu && nextMenu) {
        const scroll = document.getElementById('admin-sidebar')?.scrollTop;
        menu.querySelectorAll('a[href]').forEach((a, i) => {
          const b = nextMenu.querySelectorAll('a[href]')[i];
          if (b && b.getAttribute('href') === a.getAttribute('href')) { a.className = b.className; a.innerHTML = b.innerHTML; }
        });
        if (scroll !== undefined) document.getElementById('admin-sidebar').scrollTop = scroll;
      }
      if (push) history.pushState({ trSwap: true }, '', url);
      runScripts(content);

      const again = anchorClass && content.querySelector(anchorClass);
      if (again && anchorTop !== null) {
        window.scrollBy(0, again.getBoundingClientRect().top - anchorTop);
      }
      content.querySelector(anchorClass ? anchorClass + ' a.active' : 'h2')?.focus({ preventScroll: true });
    } catch (error) {
      if (error.name !== 'AbortError') window.location.href = url;
    } finally {
      content.removeAttribute('aria-busy');
    }
  };

  document.addEventListener('click', (event) => {
    const link = event.target.closest(SELECTOR);
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (new URL(link.href).origin !== window.location.origin) return;
    event.preventDefault();
    swap(link.href, link, true);
  });

  window.addEventListener('popstate', () => swap(window.location.href, null, false));
})();
</script>
@endonce
