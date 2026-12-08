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
     * قالب پایه‌ی هسته — نقش «قالب والد» را دارد (همان مفهوم parent theme وردپرس):
     * هر ویو/فایلی که قالب فعال ندارد از این قالب خوانده می‌شود، و وقتی هیچ قالبی
     * فعال نیست یا پوشه‌ی قالب فعال وجود ندارد، خودش قالب سایت است.
     * از ۲۰۲۶-۱۲-۰۸ ویوهای ریشه‌ی کپی‌شده از قالب RedParts حذف شدند؛ این پشتوانه
     * باعث می‌شود هیچ مسیری به آن ویوهای حذف‌شده نرسد.
     */
    public const BASE_THEME = 'bootstrap-classic';

    /**
     * قالب فعال را از cache یا DB برمی‌گرداند؛ اگر قالب فعالی ثبت نشده یا پوشه‌ی
     * ویوهایش روی دیسک نیست (مثلاً قالب RedShop که از هسته حذف شد)، قالب پایه.
     */
    public function active(): ?Theme
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            $theme = Theme::active()->first();

            if ($theme && is_dir($theme->viewsPath())) {
                return $theme;
            }

            return $this->baseTheme();
        });
    }

    /**
     * رکورد قالب پایه؛ اگر هنوز در DB ثبت نشده (نصب نیمه‌کاره) ولی پوشه‌اش هست،
     * یک نمونه‌ی ذخیره‌نشده — فقط برای مسیر ویو/asset، نه برای نمایش در فهرست قالب‌ها.
     */
    public function baseTheme(): ?Theme
    {
        $theme = Theme::where('slug', self::BASE_THEME)->first();

        if (! $theme && is_dir(resource_path('themes/' . self::BASE_THEME . '/views'))) {
            $theme = new Theme([
                'slug' => self::BASE_THEME,
                'name' => self::BASE_THEME,
            ]);
        }

        return $theme;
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

        // زنجیره‌ی جستجو: قالب فعال ← قالب پایه ← resources/views (و ماژول‌ها).
        $basePath = resource_path('themes/' . self::BASE_THEME . '/views');
        $chain = $theme->slug !== self::BASE_THEME && is_dir($basePath)
            ? [$viewsPath, $basePath]
            : [$viewsPath];

        // app('view.finder') هر بار instance جدید می‌سازد — باید از finder واقعی factory استفاده کنیم
        /** @var FileViewFinder $finder */
        $finder = app('view')->getFinder();
        $finder->setPaths($this->frontLoad($finder->getPaths(), $chain));
        $finder->flush();

        // همین مسیر را به config('view.paths') هم اضافه می‌کنیم — نه فقط finder.
        // دلیل: بعضی مکانیزم‌های داخلی خودِ لاراول (مهم‌ترین نمونه: صفحات خطا،
        // errors::404) namespace خودشون رو مستقیم از config('view.paths') در
        // لحظه‌ی render دوباره می‌سازن (RegisterErrorViewPaths::__invoke —
        // View::replaceNamespace، نه prependNamespace) — یعنی هر چیزی که فقط
        // روی finder/namespace موجود prepend کرده باشیم، همون‌جا کامل بازنویسی
        // و گم می‌شه. با اضافه‌کردن به خودِ config، این بازنویسی هم مسیر قالب
        // رو می‌بینه. برای همین resources/themes/{slug}/views/errors/404.blade.php
        // (نه vendor/errors) مسیر درستِ override صفحه‌ی ۴۰۴ هر قالبه.
        Config::set('view.paths', $this->frontLoad(config('view.paths', []), $chain));

        // override برای ویوهای namespaced ماژول‌ها (مثل shop::front.shop.index) —
        // همان قرارداد خودِ لاراول برای override پکیج‌ها (resources/views/vendor/{namespace})
        // این‌بار per-theme: هر پوشه‌ی زیر resources/themes/{slug}/views/vendor/{namespace}
        // جلوی مسیرهای همان namespace می‌نشیند (قالب فعال اول، بعد قالب پایه).
        $this->frontLoadNamespaces($finder, $chain);

        Config::set('theme.active', $theme->toArray());
        Config::set('theme.asset_url', $theme->assetUrl());
    }

    /**
     * قالب پایه را — بدون نیاز به DB — ته زنجیره‌ی جستجوی ویوها می‌گذارد تا هر رندری
     * که از میدل‌ور LoadActiveTheme رد نمی‌شود (کنسول، صف، ایمیل، فراخوانی مستقیم کنترلر)
     * هم به ویوهای آن برسد. ویوهای ریشه/ماژول که این قالب override می‌کرد حذف شده‌اند
     * (کپی RedParts بودند — ۲۰۲۶-۱۲-۰۸)، پس جای این مسیر در زنجیره تداخلی نمی‌سازد.
     * در هر درخواست وب، applyToViewFinder همین مسیر را جلوی resources/views می‌برد.
     */
    public function registerBaseFallback(): void
    {
        $basePath = resource_path('themes/' . self::BASE_THEME . '/views');

        if (! is_dir($basePath)) {
            return;
        }

        /** @var FileViewFinder $finder */
        $finder = app('view')->getFinder();

        if (! in_array($basePath, $finder->getPaths(), true)) {
            $finder->addLocation($basePath);
        }

        $viewPaths = config('view.paths', []);
        if (! in_array($basePath, $viewPaths, true)) {
            $viewPaths[] = $basePath;
            Config::set('view.paths', $viewPaths);
        }

        foreach (glob($basePath . '/vendor/*', GLOB_ONLYDIR) ?: [] as $namespaceDir) {
            $namespace = basename($namespaceDir);
            if (! in_array($namespaceDir, $finder->getHints()[$namespace] ?? [], true)) {
                $finder->addNamespace($namespace, $namespaceDir);
            }
        }
    }

    /**
     * مسیرهای $front را به همان ترتیب جلوی فهرست می‌گذارد (تکراری‌ها از جای قبلی حذف می‌شوند).
     *
     * @param  array<int, string>  $paths
     * @param  array<int, string>  $front
     * @return array<int, string>
     */
    private function frontLoad(array $paths, array $front): array
    {
        return array_values(array_merge($front, array_diff($paths, $front)));
    }

    /**
     * پوشه‌های vendor/{namespace} هر قالب زنجیره را جلوی مسیرهای همان namespace می‌گذارد.
     *
     * @param  array<int, string>  $chain
     */
    private function frontLoadNamespaces(FileViewFinder $finder, array $chain): void
    {
        $byNamespace = [];
        foreach ($chain as $path) {
            foreach (glob($path . '/vendor/*', GLOB_ONLYDIR) ?: [] as $namespaceDir) {
                $byNamespace[basename($namespaceDir)][] = $namespaceDir;
            }
        }

        foreach ($byNamespace as $namespace => $dirs) {
            $finder->replaceNamespace($namespace, $this->frontLoad($finder->getHints()[$namespace] ?? [], $dirs));
        }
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

        // فایلی که قالب فعال ندارد از قالب پایه سرو می‌شود (همان زنجیره‌ی ویوها)
        $slug = $theme->slug;
        $relative = ltrim(explode('?', $path, 2)[0], '/');
        $file = real_public_path('themes/' . $slug . '/' . $relative);
        if (! is_file($file) && $slug !== self::BASE_THEME) {
            $baseFile = real_public_path('themes/' . self::BASE_THEME . '/' . $relative);
            if (is_file($baseFile)) {
                $slug = self::BASE_THEME;
                $file = $baseFile;
            }
        }

        $url = url('themes/' . $slug) . '/' . ltrim($path, '/');
        // ۲۰۲۶-۱۱-۰۹ سئو فاز ۳: نسخه = زمان تغییر فایل ⇒ کش طولانی مرورگر (public/.htaccess) بعد از هر آپدیت خودش باطل
        // می‌شود (قبلاً آدرس ثابت بود و کش طولانی ممکن نبود)
        $mtime = @filemtime($file);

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
