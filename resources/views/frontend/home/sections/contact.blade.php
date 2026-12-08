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
      {{-- LinkedIn, WhatsApp and Facebook as one row of text links, each with its brand mark --}}
      @php($phones = $section['settings']['phones'] ?? [])
      @if(!empty($section['settings']['linkedin_url']) || $phones || !empty($section['settings']['facebook_url']))
        <div class="contact-links"><div class="contact-links-row">
          @if(!empty($section['settings']['linkedin_url']))
            <a class="textlink" href="{{ $section['settings']['linkedin_url'] }}" target="_blank" rel="noopener">{{ \App\Support\SocialIcon::svg('linkedin', 16) }}<span>{{ \App\Support\Icon::text($section['settings']['linkedin_text'] ?: 'LinkedIn') }}</span></a>
          @endif
          @foreach($phones as $phone)
            @php($number = $phone['text'] ?: $phone['heading'])
            @php($linkText = $phone['text'] ? ($phone['heading'] ?: 'WhatsApp') : 'WhatsApp')
            {{-- Opens a WhatsApp chat (wa.me takes the digits only, country code first) --}}
            <a class="textlink" href="https://wa.me/{{ preg_replace('/\D/', '', $number) }}" target="_blank" rel="noopener" aria-label="{{ $linkText }}: {{ $number }} (@ui('contact.whatsapp_opens'))" title="{{ $number }}">{{ \App\Support\SocialIcon::svg('whatsapp', 16) }}<span>{{ $linkText }} {{ \App\Support\Icon::svg('arrow-up-right', 14) }}</span></a>
          @endforeach
          @if(!empty($section['settings']['facebook_url']))
            <a class="textlink" href="{{ $section['settings']['facebook_url'] }}" target="_blank" rel="noopener">{{ \App\Support\SocialIcon::svg('facebook', 16) }}<span>{{ \App\Support\Icon::text($section['settings']['facebook_text'] ?: 'Facebook ↗') }}</span></a>
          @endif
        </div></div>
      @endif
    </div>

    <div class="contact-embed">
      <div class="contact-form-heading">
        <h3>{{ ($section['settings']['form_title'] ?? '') ?: app(\App\Services\Translation\TranslationResolver::class)->pageText('contact.form_title') }}</h3>
      </div>
      @include('frontend.partials.site.enquiry-form', ['section' => $section])
    </div>
  </div>
</section>
