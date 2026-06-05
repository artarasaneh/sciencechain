<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Facades\Cache;

class MenuService
{
    private const CACHE_TTL = 3600;

    /**
     * آیتم‌های منو را بر اساس location برمی‌گرداند.
     * هر آیتم شامل: label, url, children[] (همان ساختار)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByLocation(string $location): array
    {
        return Cache::remember("menu.location.{$location}", self::CACHE_TTL, function () use ($location) {
            $menu = Menu::where('location', $location)->first();

            return $menu ? ($menu->items ?? []) : [];
        });
    }

    /**
     * cache یک منو را پاک می‌کند.
     */
    public function clearCache(string $location): void
    {
        Cache::forget("menu.location.{$location}");
    }

    /**
     * آیتم‌های پیش‌فرض منوی اصلی برای حالتی که DB خالی است.
     *
     * @return array<int, array<string, mixed>>
     */
    public function defaultMainMenu(): array
    {
        return [
            ['label' => 'خانه',       'url' => '/',        'children' => []],
            ['label' => 'فروشگاه',    'url' => '/shop',    'children' => []],
            ['label' => 'وبلاگ',      'url' => '/blog',    'children' => []],
            ['label' => 'درباره ما',  'url' => '/about',   'children' => []],
            ['label' => 'تماس با ما', 'url' => '/contact', 'children' => []],
        ];
    }
}
