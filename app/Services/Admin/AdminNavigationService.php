<?php

namespace App\Services\Admin;

use App\Models\ContactSubmission;
use App\Models\HomeSection;
use Itqan\TranslationEngine\Models\TranslationSuggestion;
use Itqan\TranslationEngine\TranslationManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Data for the admin sidebar. */
class AdminNavigationService
{
    /** @return Collection<int, HomeSection> the home page sections, in page order */
    public function homeSections(): Collection
    {
        try {
            if (! Schema::hasTable('home_sections')) {
                return collect();
            }

            return HomeSection::query()
                ->landing()
                ->select(['id', 'section_key', 'admin_title', 'label', 'sort_order', 'is_active'])
                ->withCount('items')
                ->ordered()
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** Translation suggestions waiting for an admin decision (all languages). */
    public function pendingTranslations(): int
    {
        try {
            return TranslationManager::ready() && Schema::hasTable('translation_suggestions')
                ? TranslationSuggestion::query()->pending()->whereHas('source', fn ($q) => $q->where('active', true))->count()
                : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    public function unreadMessages(): int
    {
        try {
            return Schema::hasTable('contact_submissions')
                ? ContactSubmission::query()->where('status', 'unread')->count()
                : 0;
        } catch (Throwable) {
            return 0;
        }
    }
}
