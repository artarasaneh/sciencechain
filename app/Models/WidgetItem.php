<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WidgetItem extends Model
{
    protected $fillable = ['widget_id', 'title', 'url', 'order', 'target', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /** فقط آیتم‌های فعال */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class);
    }
}
