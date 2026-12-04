<section class="paper faq-section" id="faq">
  <div class="wrap about-faq">
    <h3>{!! $section['title'] !!}</h3>
    <div>
      @foreach($section['items']['faq'] ?? [] as $item)
        <details>
          <summary>{{ $item['title'] }}</summary>
          <p>{{ $item['text'] }}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>
