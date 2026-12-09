<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactSubmission;
use App\Models\ExternalGuestMap\Edge as GuestMapEdge;
use App\Models\ExternalGuestMap\Place as GuestMapPlace;
use App\Models\FooterMenuItem;
use App\Models\HomeSection;
use App\Models\Insight;
use App\Models\NavigationMenuItem;
use App\Models\SocialLink;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $sections = HomeSection::query()->landing();

        return view('admin.dashboard.index', [
            'homeSections' => (clone $sections)->count(),
            'shownHomeSections' => (clone $sections)->where('is_active', true)->count(),
            'insights' => Insight::query()->count(),
            'visibleInsights' => Insight::query()->where('is_active', true)->count(),
            'messages' => Schema::hasTable('contact_submissions') ? ContactSubmission::query()->where('status', '!=', 'spam')->count() : 0,
            'unreadMessages' => Schema::hasTable('contact_submissions') ? ContactSubmission::query()->where('status', 'unread')->count() : 0,
            'headerMenuItems' => NavigationMenuItem::query()->where('is_active', true)->count(),
            'footerMenuItems' => FooterMenuItem::query()->where('is_active', true)->count(),
            'socialLinks' => SocialLink::query()->where('is_active', true)->count(),
            'guestMapPlaces' => Schema::hasTable('ext_guest_map_places') ? GuestMapPlace::query()->count() : 0,
            'guestMapPaths' => Schema::hasTable('ext_guest_map_edges') ? GuestMapEdge::query()->count() : 0,
        ]);
    }
}
