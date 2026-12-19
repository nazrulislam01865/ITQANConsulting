{{-- The engine's own neutral stylesheet (config translation.admin.stylesheet).
     Printed inline once per page, so it works with any layout and any stack name. --}}
@if(config('translation.admin.stylesheet', true))
  @once
    <style>{!! \Itqan\TranslationEngine\TranslationEngineServiceProvider::stylesheet() !!}</style>
  @endonce
@endif
