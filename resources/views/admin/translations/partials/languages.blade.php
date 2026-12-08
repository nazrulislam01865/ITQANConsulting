{{-- Bangla | Chinese switch. Each language is reviewed on its own. --}}
@php $counts = $counts ?? []; @endphp
<div class="tr-langs" role="tablist" aria-label="Language">
  @foreach($languages as $language)
    <a role="tab" aria-selected="{{ $language->code === $locale ? 'true' : 'false' }}"
       class="{{ $language->code === $locale ? 'active' : '' }}"
       href="{{ request()->fullUrlWithQuery(['locale' => $language->code, 'page' => null]) }}">
      <span class="tr-lang-name">
        <span>{{ $language->name }}</span>
        <small lang="{{ $language->code }}">{{ $language->native_name }}</small>
      </span>
      @if(($counts[$language->code] ?? 0) > 0)<span class="nav-count" aria-label="{{ $counts[$language->code] }} waiting for review">{{ $counts[$language->code] }}</span>@endif
    </a>
  @endforeach
</div>
@once
<script>
// Language tabs and status filters swap the page content in place instead of
// reloading, so the screen does not jump. Any problem falls back to a normal load.
(() => {
  document.addEventListener('click', async (event) => {
    const link = event.target.closest('.tr-langs a, .tr-filters a');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();

    const content = document.querySelector('.content');
    const scrollY = window.scrollY;
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(link.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!response.ok || response.redirected) throw new Error('reload');
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const next = page.querySelector('.content');
      if (!next) throw new Error('reload');

      content.innerHTML = next.innerHTML;
      document.title = page.title;
      history.pushState({ trSwap: true }, '', link.href);
      window.scrollTo(0, scrollY);
      const selector = link.closest('.tr-langs') ? '.tr-langs a.active' : '.tr-filters a.active';
      content.querySelector(selector)?.focus({ preventScroll: true });
    } catch (error) {
      window.location.href = link.href;
    } finally {
      content.removeAttribute('aria-busy');
    }
  });

  window.addEventListener('popstate', (event) => {
    if (event.state && event.state.trSwap !== undefined) window.location.reload();
  });
  history.replaceState({ trSwap: false }, '', window.location.href);
})();
</script>
@endonce
