<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Itqan\TranslationEngine\Attributes\Translatable;

// The link text and its group heading are translated (config/translation.php 'models').
#[Translatable(
    type: 'footer_menu_item',
    group: 'footer_menu',
    groupLabel: 'Footer menu',
    editRoute: 'admin.footer-menu.index',
    fields: [
        'label' => 'footer_label',
        'group_title' => ['context' => 'footer_heading', 'label' => 'Group title'],
    ],
    label: 'Footer menu › {label}',
    active: 'is_active',
    scope: 'currentSite',
)]
class FooterMenuItem extends Model
{
    protected $fillable = [
        'group_key',
        'group_title',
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
        return $query->orderBy('group_key')->orderBy('sort_order')->orderBy('id');
    }
}
