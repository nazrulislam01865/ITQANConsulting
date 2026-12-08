<footer class="site-footer">
  <div class="wrap footer-columns">
    <div class="footer-brand">
      @include('frontend.partials.site.brand')
      @if(!empty($site['tagline']))
        <p>{{ $site['tagline'] }}</p>
      @endif
      @if(!empty($socialLinks))
        <div class="footer-socials">
          @include('frontend.partials.social-links', ['socialLinks' => $socialLinks])
        </div>
      @endif
    </div>

    @foreach($footer['menus'] ?? [] as $menu)
      <div class="footer-column">
        <h3>{{ $menu['title'] }}</h3>
        @foreach($menu['items'] as $link)
          <a href="{{ $link['href'] }}">{{ $link['label'] }}</a>
        @endforeach
      </div>
    @endforeach
  </div>

  <div class="wrap footer-bottom">
    <span>{{ $footer['copyright'] ?? '' }}@if(!empty($site['address'])) · {{ $site['address'] }}@endif</span>
    <a href="#top" data-footer-top>@ui('general.back_to_top') {{ \App\Support\Icon::svg('arrow-up', 14) }}</a>
  </div>
</footer>
