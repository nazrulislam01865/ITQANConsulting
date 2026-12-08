@php($quotes = $section['items']['testimonial'] ?? [])
<section class="section dark testimonials-home" id="testimonials">
  <div class="wrap">
    @include('frontend.partials.site.section-head', ['section' => $section])

    @if($quotes)
      <div class="story-layout" data-stories>
        <div class="quote-track" tabindex="0" role="region" aria-label="@ui('testimonials.region')" data-story-track>
          @foreach($quotes as $index => $item)
            <figure class="quote" id="story-{{ $item['id'] }}" data-story="{{ $item['id'] }}">
              <div class="story-media">
                @if($item['image_url'])
                  <img src="{{ $item['image_url'] }}" alt="" loading="lazy">
                @endif
                @if(!empty($item['settings']['image_note']))
                  <span>{{ $item['settings']['image_note'] }}</span>
                @endif
              </div>
              <div class="story-caption">
                @if($item['badge'])
                  <p class="eyebrow"><i></i>{{ $item['badge'] }}</p>
                @endif
                <blockquote>“{{ $item['text'] }}”</blockquote>
                <figcaption>{{ $item['title'] }}@if($item['subtitle']) · {{ $item['subtitle'] }}@endif</figcaption>
              </div>
            </figure>
          @endforeach
        </div>

        <div class="story-side">
          <div class="story-choices">
            @foreach($quotes as $index => $item)
              <button class="story-choice" type="button" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="story-{{ $item['id'] }}" data-story-choice="{{ $item['id'] }}">
                <span class="story-thumb">
                  @if($item['image_url'])
                    <img src="{{ $item['image_url'] }}" alt="" loading="lazy">
                  @endif
                </span>
                <span>
                  <small>{{ $item['settings']['short_label'] ?? '' }}</small>
                  <strong>{{ $item['title'] }}</strong>
                </span>
                <span class="story-arrow">{{ \App\Support\Icon::svg('arrow-up-right') }}</span>
              </button>
            @endforeach
          </div>
          <div class="quote-controls">
            <button type="button" aria-label="@ui('testimonials.previous')" data-story-prev>{{ \App\Support\Icon::svg('arrow-left') }}</button>
            <button type="button" aria-label="@ui('testimonials.next')" data-story-next>{{ \App\Support\Icon::svg('arrow-right') }}</button>
          </div>
        </div>
      </div>
    @endif
  </div>
</section>
