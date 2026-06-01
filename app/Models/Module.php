<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'version',
        'description',
        'author',
        'icon',
        'dependencies',
        'settings',
        'status',
        'path',
        'installed_at',
        'activated_at',
    ];

    protected $casts = [
        'dependencies' => 'array',
        'settings'     => 'array',
        'installed_at' => 'datetime',
        'activated_at' => 'datetime',
    ];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isInactive(): bool
    {
        return $this->status === 'inactive';
    }

    public function hasError(): bool
    {
        return $this->status === 'error';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /** مسیر کامل فیزیکی پوشه ماژول */
    public function getFullPathAttribute(): string
    {
        return base_path($this->path);
    }
}
