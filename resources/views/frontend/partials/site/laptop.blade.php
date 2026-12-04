{{-- Laptop frame around a screenshot. Expects $image (URL or null) and $alt. --}}
<div class="laptop-scene">
  <div class="laptop">
    <div class="laptop-lid">
      <div class="laptop-glint" aria-hidden="true"></div>
      <span class="laptop-camera" aria-hidden="true"></span>
      <div class="laptop-screen">
        @if($image)
          <img src="{{ $image }}" alt="{{ $alt }}" loading="lazy">
        @else
          <span class="laptop-placeholder" aria-hidden="true">{{ $alt }}</span>
        @endif
      </div>
    </div>
    <div class="laptop-base" aria-hidden="true"><span></span></div>
  </div>
</div>
