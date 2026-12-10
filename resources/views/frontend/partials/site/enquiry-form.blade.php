{{-- Enquiry form. Saves to "Contact Responses" in /admin through the existing contact.submit route.
     All fixed wording comes from config/ui_text.php (contact.*), so it shows in the page's language. --}}
@php
  // The controller sends keys of config/ui_text.php (contact.error_*); anything else is shown as it is.
  $pageText = app(\Itqan\TranslationEngine\TranslationResolver::class);
  $say = fn ($message) => is_string($message) && is_array(config('ui_text.' . $message)) ? $pageText->pageText($message) : (string) $message;
  $formErrors = array_values(array_unique(array_map($say, $errors->all())));
  $status = session('status') ? $say(session('status')) : null;
@endphp
<form id="enquiry-form" method="POST" action="{{ route('contact.submit') }}#contact">
  @csrf

  {{-- Spam traps. The first field is hidden from visitors (bots fill it); the second
       says when the form was shown, so a message sent in under a second is caught. --}}
  <div aria-hidden="true" style="position:absolute;inset-inline-start:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
    <label>Leave this empty <input type="text" name="trap_url" value="" tabindex="-1" autocomplete="off"></label>
  </div>
  <input type="hidden" name="form_started" value="{{ \App\Services\Frontend\ContactSpamGuard::startToken() }}">

  @if($status)
    <p class="form-status success" role="status">{{ $status }}</p>
  @endif
  @if($formErrors)
    <div class="form-status error" role="alert">
      @foreach($formErrors as $error)
        <p>{{ $error }}</p>
      @endforeach
    </div>
  @endif

  <div class="enquiry-fields">
    <label><span>@ui('contact.name') <i class="req" aria-hidden="true">*</i><span class="sr-only">(@ui('contact.required'))</span></span>
      <input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="160" @if($errors->has('name')) aria-invalid="true" @endif>
    </label>
    <label><span>@ui('contact.email') <i class="req" aria-hidden="true">*</i><span class="sr-only">(@ui('contact.required'))</span></span>
      <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="190" @if($errors->has('email')) aria-invalid="true" @endif>
    </label>
    <label><span>@ui('contact.phone')</span>
      <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="80">
    </label>
    <label><span>@ui('contact.company')</span>
      <input name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="180">
    </label>
  </div>

  @if(!empty($section['settings']['topics']))
    <label><span>@ui('contact.topic')</span>
      <select name="need">
        <option value="">@ui('contact.choose_topic')</option>
        @foreach($section['settings']['topics'] as $topic)
          <option value="{{ $topic }}" @selected(old('need') === $topic)>{{ $topic }}</option>
        @endforeach
      </select>
    </label>
  @endif

  <label><span>@ui('contact.message') <i class="req" aria-hidden="true">*</i><span class="sr-only">(@ui('contact.required'))</span></span>
    <textarea name="message" rows="5" required maxlength="5000" @if($errors->has('message')) aria-invalid="true" @endif>{{ old('message') }}</textarea>
  </label>

  @if(config('itqan_contact.captcha.enabled') && config('itqan_contact.captcha.site_key'))
    <div class="enquiry-check">
      {{-- hl: the CAPTCHA's own words in the page's language --}}
      <div class="g-recaptcha" data-sitekey="{{ config('itqan_contact.captcha.site_key') }}"></div>
    </div>
    @push('scripts')
      <script src="https://www.google.com/recaptcha/api.js?hl={{ \App\Support\SiteLocale::htmlLang() }}" async defer></script>
    @endpush
  @endif

  <button class="button blue" type="submit">{{ \App\Support\Icon::text(!empty($section['button']['text']) ? $section['button']['text'] : app(\Itqan\TranslationEngine\TranslationResolver::class)->pageText('contact.send')) }}</button>
</form>
