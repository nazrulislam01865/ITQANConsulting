{{-- "Back to Our products" (or any section the admin came from), on every translation tab. --}}
@if(($contextGroup = \App\Http\Controllers\Admin\TranslationController::contextGroup()) && ($editPage = \App\Http\Controllers\Admin\TranslationController::editPageFor($contextGroup)))
  <p class="tr-back"><a href="{{ $editPage['url'] }}">← Back to {{ $editPage['label'] }}</a></p>
@endif
