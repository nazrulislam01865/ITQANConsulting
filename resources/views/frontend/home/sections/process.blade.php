<section class="section dark" id="approach">
  <div class="wrap process">
    <div class="process-visual">
      @if(!empty($section['settings']['image']))
        <img src="{{ $section['settings']['image'] }}" alt="" loading="lazy">
      @endif
      <div>
        @if(!empty($section['label']))
          <p class="eyebrow"><i></i>{{ $section['label'] }}</p>
        @endif
        <h2>{!! $section['title'] !!}</h2>
      </div>
    </div>

    <ol class="steps">
      @foreach($section['items']['step'] ?? [] as $item)
        <li>
          <span>{{ $item['badge'] }}</span>
          <div>
            <h3>{{ $item['title'] }}</h3>
            <p>{{ $item['text'] }}</p>
          </div>
        </li>
      @endforeach
    </ol>
  </div>
</section>
