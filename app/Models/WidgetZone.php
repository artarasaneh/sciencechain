<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WidgetZone extends Model
{
    protected $fillable = ['name', 'label', 'description'];

    public function getRouteKeyName(): string
    {
        return 'name';
    }

    /**
     * ویجت‌های اختصاص‌یافته به این zone
     */
    public function widgets(): BelongsToMany
    {
        return $this->belongsToMany(Widget::class, 'widget_zone_assignments', 'zone_name', 'widget_id', 'name', 'id')
                    ->withPivot('order')
                    ->orderByPivot('order');
    }
}
