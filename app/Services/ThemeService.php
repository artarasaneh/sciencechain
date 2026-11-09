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

        // همین مسیر را به config('view.paths') هم اضافه می‌کنیم — نه فقط finder.
        // دلیل: بعضی مکانیزم‌های داخلی خودِ لاراول (مهم‌ترین نمونه: صفحات خطا،
        // errors::404) namespace خودشون رو مستقیم از config('view.paths') در
        // لحظه‌ی render دوباره می‌سازن (RegisterErrorViewPaths::__invoke —
        // View::replaceNamespace، نه prependNamespace) — یعنی هر چیزی که فقط
        // روی finder/namespace موجود prepend کرده باشیم، همون‌جا کامل بازنویسی
        // و گم می‌شه. با اضافه‌کردن به خودِ config، این بازنویسی هم مسیر قالب
        // رو می‌بینه. برای همین resources/themes/{slug}/views/errors/404.blade.php
        // (نه vendor/errors) مسیر درستِ override صفحه‌ی ۴۰۴ هر قالبه.
        $viewPaths = config('view.paths', []);
        if (! in_array($viewsPath, $viewPaths, true)) {
            array_unshift($viewPaths, $viewsPath);
            Config::set('view.paths', $viewPaths);
        }

        // override برای ویوهای namespaced ماژول‌ها (مثل shop::front.shop.index) —
        // همان قرارداد خودِ لاراول برای override پکیج‌ها (resources/views/vendor/{namespace})
        // این‌بار per-theme: هر پوشه‌ی زیر resources/themes/{slug}/views/vendor/{namespace}
        // به‌عنوان اولین مسیر جستجوی همان namespace ثبت می‌شود.
        $vendorPath = $viewsPath . '/vendor';
        if (is_dir($vendorPath)) {
            foreach (glob($vendorPath . '/*', GLOB_ONLYDIR) ?: [] as $namespaceDir) {
                $finder->prependNamespace(basename($namespaceDir), $namespaceDir);
            }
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

        $url = $theme->assetUrl($path);
        // ۲۰۲۶-۱۱-۰۹ سئو فاز ۳: نسخه = زمان تغییر فایل ⇒ کش طولانی مرورگر (public/.htaccess) بعد از هر آپدیت خودش باطل
        // می‌شود (قبلاً آدرس ثابت بود و کش طولانی ممکن نبود)
        $mtime = @filemtime(real_public_path('themes/' . $theme->slug . '/' . ltrim(strtok($path, '?'), '/')));

        return $mtime && ! str_contains($path, '?') ? $url . '?v=' . $mtime : $url;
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
