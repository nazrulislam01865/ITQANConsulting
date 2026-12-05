<section class="section paper contact-section" id="contact">
  <div class="wrap contact-grid">
    <div>
      @if(!empty($section['label']))
        <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
      @endif
      <h2>{!! $section['title'] !!}</h2>
      @if(!empty($section['lead']))
        <p>{{ $section['lead'] }}</p>
      @endif
      @if(!empty($section['settings']['location']))
        <p class="contact-location">{{ $section['settings']['location'] }}</p>
      @endif
      @if(!empty($section['settings']['linkedin_url']))
        <a class="textlink" href="{{ $section['settings']['linkedin_url'] }}" target="_blank" rel="noopener">{{ \App\Support\Icon::text($section['settings']['linkedin_text'] ?: 'LinkedIn') }}</a>
      @endif
    </div>

    <div class="contact-embed">
      <div class="contact-form-heading">
        <h3>{{ $section['settings']['form_title'] ?? 'Send an enquiry' }}</h3>
      </div>
      @include('frontend.partials.site.enquiry-form', ['section' => $section])
    </div>
  </div>
</section>
