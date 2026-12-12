<?php

namespace Itqan\EventThemes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reusable starting design (Ramadan, Eid-ul-Fitr, Christmas). Values are
 * JSON: ['colors' => [area => [role => '#hex']], 'images' => [area => [slot => path]],
 * 'settings' => [area => [name => value]]].
 *
 * @property array<string,mixed>|null $values
 */
class ThemePreset extends Model
{
    protected $table = 'event_theme_presets';

    protected $fillable = ['key', 'name', 'description', 'message', 'icon', 'values'];

    protected $casts = [
        'values' => 'array',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(ThemeEvent::class, 'preset_id');
    }
}
