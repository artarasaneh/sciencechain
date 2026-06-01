<?php

namespace App\Services;

use App\Models\Theme;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\View\FileViewFinder;

class ThemeService
{
    private const CACHE_KEY = 'active_theme';
    private const CACHE_TTL = 3600; // ۶۰ دقیقه

    /**
     * قالب فعال را از cache یا DB برمی‌گرداند.
     */
    public function active(): ?Theme
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return Theme::active()->first();
        });
    }

    /**
     * یک قالب را فعال می‌کند و بقیه را غیرفعال می‌کند.
     */
    public function activate(string $slug): Theme
    {
        Theme::query()->update(['is_active' => false]);

        $theme = Theme::where('slug', $slug)->firstOrFail();
        $theme->update(['is_active' => true]);

        $this->clearCache();

        return $theme;
    }

    /**
     * cache قالب را پاک می‌کند.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * مسیر view فعال را به ViewFinder اضافه می‌کند.
     */
    public function applyToViewFinder(): void
    {
        $theme = $this->active();

        if (! $theme) {
            return;
        }

        $viewsPath = $theme->viewsPath();

        if (! is_dir($viewsPath)) {
            return;
        }

        // app('view.finder') هر بار instance جدید می‌سازد — باید از finder واقعی factory استفاده کنیم
        /** @var FileViewFinder $finder */
        $finder = app('view')->getFinder();

        // از افزوده‌شدن مجدد همان مسیر جلوگیری می‌کنیم
        if (! in_array($viewsPath, $finder->getPaths(), true)) {
            $finder->prependLocation($viewsPath);
        }

        Config::set('theme.active', $theme->toArray());
        Config::set('theme.asset_url', $theme->assetUrl());
    }

    /**
     * URL یک asset قالب فعال را برمی‌گرداند.
     */
    public function asset(string $path): string
    {
        $theme = $this->active();

        if (! $theme) {
            return asset($path);
        }

        return $theme->assetUrl($path);
    }

    /**
     * نام view با پیشوند slug قالب را برمی‌گرداند.
     */
    public function view(string $name): string
    {
        $theme = $this->active();

        return $theme ? "themes.{$theme->slug}.{$name}" : $name;
    }
}
