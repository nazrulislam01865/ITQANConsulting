{{-- Added before </body> by the TranslatePage middleware (config translation.auto.script). --}}
@php($digitSet = app(\Itqan\TranslationEngine\Languages::class)->digits($locale))
<script data-no-translate @if($nonce = \Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ $nonce }}" @endif>
window.trScreenTextConfig = @json([
  'locale' => $locale,
  'source' => $source,
  'dictionaryUrl' => $dictionaryUrl,
  'discoverUrl' => $discoverUrl,
  'maxLength' => (int) config('translation.auto.max_length', 500),
  'digits' => $digitSet ? array_values($digitSet) : null,
]);
{!! \Itqan\TranslationEngine\ScreenText\Dictionary::script() !!}
</script>
