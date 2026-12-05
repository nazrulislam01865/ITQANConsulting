{{-- Enquiry form. Saves to "Contact Responses" in /admin through the existing contact.submit route. --}}
<form id="enquiry-form" method="POST" action="{{ route('contact.submit') }}#contact">
  @csrf

  @if(session('status'))
    <p class="form-status success" role="status">{{ session('status') }}</p>
  @endif
  @if($errors->any())
    <div class="form-status error" role="alert">
      @foreach($errors->all() as $error)
        <p>{{ $error }}</p>
      @endforeach
    </div>
  @endif

  <div class="enquiry-fields">
    <label>Your name
      <input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="160">
    </label>
    <label>Work email
      <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="190">
    </label>
    <label>Mobile number <small>(optional)</small>
      <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="80">
    </label>
    <label>Company <small>(optional)</small>
      <input name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="180">
    </label>
  </div>

  @if(!empty($section['settings']['topics']))
    <label>Topic
      <select name="need">
        <option value="">Select a topic</option>
        @foreach($section['settings']['topics'] as $topic)
          <option value="{{ $topic }}" @selected(old('need') === $topic)>{{ $topic }}</option>
        @endforeach
      </select>
    </label>
  @endif

  <label>What would you like to improve?
    <textarea name="message" rows="5" required maxlength="5000">{{ old('message') }}</textarea>
  </label>

  @if(config('itqan_contact.captcha.enabled') && config('itqan_contact.captcha.site_key'))
    <div class="enquiry-check">
      <div class="g-recaptcha" data-sitekey="{{ config('itqan_contact.captcha.site_key') }}"></div>
    </div>
    @push('scripts')
      <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endpush
  @endif

  <button class="button blue" type="submit">{{ \App\Support\Icon::text($section['button']['text'] ?? 'Send enquiry') }}</button>
</form>
