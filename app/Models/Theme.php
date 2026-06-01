<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'preview_image',
        'is_active',
        'version',
        'author',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * فقط قالب فعال را برمی‌گرداند.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * مسیر پوشه views قالب
     */
    public function viewsPath(): string
    {
        return resource_path("themes/{$this->slug}/views");
    }

    /**
     * مسیر پوشه assets قالب (در public)
     */
    public function publicAssetsPath(): string
    {
        return public_path("themes/{$this->slug}");
    }

    /**
     * URL پایه assets عمومی قالب
     */
    public function assetUrl(string $path = ''): string
    {
        $base = url("themes/{$this->slug}");

        return $path ? $base . '/' . ltrim($path, '/') : $base;
    }
}
