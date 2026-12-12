@php
  // On the translation pages, the section the admin came from (e.g. Our products)
  // stays marked in this menu, next to Translations.
  $translationGroup = request()->routeIs('translation-engine.*') ? \Itqan\TranslationEngine\Http\Controllers\TranslationController::contextGroup() : null;
  $homeOpen = request()->routeIs('admin.home.*')
    || ($translationGroup !== null && ($adminHomeSections ?? collect())->contains('section_key', $translationGroup));
  $currentHomeSection = request()->route('section');
@endphp

<aside class="sidebar" id="admin-sidebar">
  @include('admin.partials.brand', [
    'href' => route('admin.dashboard'),
    'title' => 'ITQAN Admin',
    'subtitle' => 'Backend Control',
  ])

  <nav class="sidebar-nav" aria-label="Admin navigation">
    <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Dashboard</a>

    <p class="sidebar-label">Content</p>
    <div class="nav-group {{ $homeOpen ? 'open' : '' }}" data-nav-group>
      <button class="nav-parent {{ $homeOpen ? 'active' : '' }}" type="button" data-nav-toggle data-storage-key="itqan-admin-home-menu" aria-expanded="{{ $homeOpen ? 'true' : 'false' }}">
        <span>Home Page</span>
        <span class="nav-caret" aria-hidden="true">⌄</span>
      </button>

      <div class="submenu" aria-label="Home page sections">
        <a class="{{ request()->routeIs('admin.home.index') ? 'active' : '' }}" href="{{ route('admin.home.index') }}">All sections</a>

        @foreach(($adminHomeSections ?? collect()) as $homeSection)
          @php
            $isCurrentSection = (request()->routeIs('admin.home.sections.edit')
              && $currentHomeSection instanceof \App\Models\HomeSection
              && $currentHomeSection->is($homeSection))
              || ($translationGroup !== null && $homeSection->section_key === $translationGroup);
          @endphp
          <a class="{{ $isCurrentSection ? 'active' : '' }}" href="{{ route('admin.home.sections.edit', $homeSection) }}" @if($isCurrentSection) aria-current="page" @endif>
            <span>{{ $homeSection->admin_title }}</span>
            <small>{{ $homeSection->items_count }} {{ \Illuminate\Support\Str::plural('item', $homeSection->items_count) }}</small>
          </a>
        @endforeach
      </div>
    </div>
    <a class="{{ request()->routeIs('admin.insights.*') || $translationGroup === 'insights' ? 'active' : '' }}" href="{{ route('admin.insights.index') }}">Insights</a>
    <a class="sidebar-link-count {{ request()->routeIs('translation-engine.*') ? 'active' : '' }}" href="{{ route('translation-engine.index') }}">
      <span>Translations</span>
      @if(($adminPendingTranslations ?? 0) > 0)
        <span class="nav-count" aria-label="{{ $adminPendingTranslations }} waiting for review">{{ $adminPendingTranslations }}</span>
      @endif
    </a>

    <a class="{{ request()->routeIs('event-themes.*') ? 'active' : '' }}" href="{{ route('event-themes.events.index') }}">Event themes</a>

    <p class="sidebar-label">Inbox</p>
    <a class="sidebar-link-count {{ request()->routeIs('admin.contact-submissions.*') ? 'active' : '' }}" href="{{ route('admin.contact-submissions.index') }}">
      <span>Contact messages</span>
      @if(($adminUnreadMessages ?? 0) > 0)
        <span class="nav-count" aria-label="{{ $adminUnreadMessages }} unread">{{ $adminUnreadMessages }}</span>
      @endif
    </a>

    <p class="sidebar-label">Site</p>
    <a class="{{ request()->routeIs('admin.site-settings.*') || $translationGroup === 'site_settings' ? 'active' : '' }}" href="{{ route('admin.site-settings.edit') }}">Site settings &amp; logo</a>
    <a class="{{ request()->routeIs('admin.header-menu.*') || $translationGroup === 'header_menu' ? 'active' : '' }}" href="{{ route('admin.header-menu.index') }}">Header menu</a>
    <a class="{{ request()->routeIs('admin.footer-menu.*') || $translationGroup === 'footer_menu' ? 'active' : '' }}" href="{{ route('admin.footer-menu.index') }}">Footer menu</a>
    <a class="{{ request()->routeIs('admin.social-links.*') ? 'active' : '' }}" href="{{ route('admin.social-links.index') }}">Social links</a>

    <p class="sidebar-label">Website</p>
    <a href="{{ route('home') }}" target="_blank" rel="noopener">View website ↗</a>
  </nav>
</aside>
