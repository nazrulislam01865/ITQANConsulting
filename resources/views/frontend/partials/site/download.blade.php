{{-- Download button. Shows a disabled button and a note when no link is set yet. Expects $section. --}}
@if($section['button'])
  <div class="about-download">
    @if($section['button']['url'])
      <a class="about-download-button" href="{{ $section['button']['url'] }}">{{ $section['button']['text'] }}</a>
    @else
      <button class="about-download-button" type="button" disabled>{{ $section['button']['text'] }}</button>
    @endif
    @if(!empty($section['settings']['button_note']) && ! $section['button']['url'])
      <small>{{ $section['settings']['button_note'] }}</small>
    @endif
  </div>
@endif
