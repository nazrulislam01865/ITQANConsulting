{{-- Small round button next to the logo that plays how to say "ITQAN".
     The clip comes from Admin > Site Settings, or public/audio when none is uploaded.
     site.js shows the button and plays one Audio object; without an audio file nothing is rendered. --}}
@if(!empty($site['pronunciation_audio_url']))
  <button class="pronunciation-button" type="button" data-pronunciation="{{ $site['pronunciation_audio_url'] }}"
          aria-label="@ui('header.hear_name')" aria-pressed="false" title="@ui('header.hear_name')" hidden
          data-say-play="@ui('header.hear_name')" data-say-stop="@ui('header.stop_name')" data-say-failed="@ui('header.audio_failed')">
    <span class="pronunciation-play" aria-hidden="true">{{ \App\Support\Icon::svg('play', 13) }}</span>
    <span class="pronunciation-stop" aria-hidden="true">{{ \App\Support\Icon::svg('square', 13) }}</span>
  </button>
  <span class="pronunciation-status" role="status" data-pronunciation-status></span>
@endif
