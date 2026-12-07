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
      @if(!empty($section['settings']['phones']))
        <ul class="contact-phones">
          @foreach($section['settings']['phones'] as $phone)
            @php($number = $phone['text'] ?: $phone['heading'])
            {{-- Each number opens a WhatsApp chat (wa.me takes the digits only, country code first) --}}
            <li>
              {{ \App\Support\Icon::svg('message-circle', 18) }}
              <span>
                @if($phone['text'] && $phone['heading'])<small>{{ $phone['heading'] }}</small>@endif
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $number) }}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp: {{ $number }} (opens in a new tab)">{{ $number }}</a>
              </span>
            </li>
          @endforeach
        </ul>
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
