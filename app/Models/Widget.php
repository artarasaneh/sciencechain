<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Widget extends Model
{
    protected $fillable = ['title', 'type', 'content', 'settings', 'is_active', 'order'];

    protected $casts = ['is_active' => 'boolean', 'settings' => 'array'];

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /** فقط ویجت‌های فعال */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function items(): HasMany
    {
        return $this->hasMany(WidgetItem::class)->orderBy('order');
    }

    public function zones(): BelongsToMany
    {
        return $this->belongsToMany(WidgetZone::class, 'widget_zone_assignments', 'widget_id', 'zone_name', 'id', 'name')
                    ->withPivot('order')
                    ->orderByPivot('order');
    }
}
