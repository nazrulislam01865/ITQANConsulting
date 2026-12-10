<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Itqan\TranslationEngine\Attributes\Translatable;

// The link text is translated (config/translation.php 'models').
#[Translatable(
    type: 'navigation_menu_item',
    group: 'header_menu',
    groupLabel: 'Header menu',
    editRoute: 'admin.header-menu.index',
    fields: ['label' => 'navigation_label'],
    label: 'Header menu › {label}',
    active: 'is_active',
    scope: 'currentSite',
)]
class NavigationMenuItem extends Model
{
    protected $fillable = [
        'label',
        'route_name',
        'url',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Links of the current site. Old website links (switched off and saved only
     * as a route name, or as plain text) are left in the table but not shown.
     */
    public function scopeCurrentSite(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->whereNotNull('url')->orWhere('is_active', true));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
