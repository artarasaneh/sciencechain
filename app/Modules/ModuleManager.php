<?php

namespace App\Modules;

use App\Models\Module;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ModuleManager
{
    private string $modulesPath;

    public function __construct()
    {
        $this->modulesPath = base_path('modules');
    }

    /**
     * اسکن پوشه modules و بازگشت manifest همه ماژول‌های یافت‌شده
     */
    public function discover(): Collection
    {
        if (! File::isDirectory($this->modulesPath)) {
            return collect();
        }

        $modules = collect();

        foreach (File::directories($this->modulesPath) as $path) {
            $manifestPath = $path . '/module.json';
            if (! File::exists($manifestPath)) {
                continue;
            }

            $manifest = json_decode(File::get($manifestPath), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                continue;
            }

            $modules->push(array_merge($manifest, [
                'path'        => 'modules/' . basename($path),
                'folder_name' => basename($path),
            ]));
        }

        return $modules;
    }

    /**
     * نصب ماژول: ثبت در DB و اجرای migration
     */
    public function install(string $slug): Module
    {
        $manifest = $this->discover()->firstWhere('slug', $slug);

        if (! $manifest) {
            throw new \RuntimeException("ماژول [{$slug}] در پوشه modules یافت نشد.");
        }

        // بررسی وابستگی‌ها
        $this->checkDependencies($manifest['dependencies'] ?? []);

        $module = Module::updateOrCreate(
            ['slug' => $slug],
            [
                'name'         => $manifest['name'],
                'version'      => $manifest['version'] ?? '1.0.0',
                'description'  => $manifest['description'] ?? null,
                'author'       => $manifest['author'] ?? null,
                'icon'         => $manifest['icon'] ?? 'squares-plus',
                'dependencies' => $manifest['dependencies'] ?? [],
                'path'         => $manifest['path'],
                'status'       => 'inactive',
                'installed_at' => now(),
            ]
        );

        $migrationsPath = base_path($manifest['path'] . '/Database/Migrations');
        if (File::isDirectory($migrationsPath)) {
            Artisan::call('migrate', [
                '--path'  => $manifest['path'] . '/Database/Migrations',
                '--force' => true,
            ]);
        }

        $this->clearCache();

        return $module;
    }

    /**
     * فعال‌سازی ماژول نصب‌شده
     */
    public function activate(string $slug): Module
    {
        $module = Module::where('slug', $slug)->firstOrFail();

        $module->update([
            'status'       => 'active',
            'activated_at' => now(),
        ]);

        $this->clearActivationCaches();

        return $module;
    }

    /**
     * غیرفعال‌سازی ماژول
     */
    public function deactivate(string $slug): Module
    {
        $module = Module::where('slug', $slug)->firstOrFail();

        $module->update(['status' => 'inactive']);

        $this->clearActivationCaches();

        return $module;
    }

    /**
     * به‌روزرسانی (نصب مجدد) یک ماژول نصب‌شده بعد از جایگزینی فایل‌هایش: فقط migrationهای جدید را اجرا می‌کند
     * و متای رکورد (نسخه/نام/توضیح/وابستگی) را از module.json تازه می‌کند.
     *
     * هیچ rollback و drop‌ای انجام نمی‌شود ⇒ دادهٔ موجود ماژول (مثل ریدایرکت‌ها و متای سئو) دست‌نخورده می‌ماند.
     * وضعیت فعال/غیرفعال هم عوض نمی‌شود (برخلاف install که ماژول را inactive می‌گذارد).
     */
    public function refresh(string $slug): Module
    {
        $module   = Module::where('slug', $slug)->firstOrFail();
        $manifest = $this->discover()->firstWhere('slug', $slug);

        if (! $manifest) {
            throw new \RuntimeException("ماژول [{$slug}] در پوشه modules یافت نشد.");
        }

        $migrationsPath = base_path($manifest['path'] . '/Database/Migrations');
        if (File::isDirectory($migrationsPath)) {
            Artisan::call('migrate', [
                '--path'  => $manifest['path'] . '/Database/Migrations',
                '--force' => true,
            ]);
        }

        $module->update([
            'name'         => $manifest['name'],
            'version'      => $manifest['version'] ?? $module->version,
            'description'  => $manifest['description'] ?? $module->description,
            'author'       => $manifest['author'] ?? $module->author,
            'icon'         => $manifest['icon'] ?? $module->icon,
            'dependencies' => $manifest['dependencies'] ?? [],
            'path'         => $manifest['path'],
        ]);

        $this->clearCache();

        return $module->refresh();
    }

    /**
     * حذف ماژول: rollback migrations و حذف رکورد DB
     */
    public function uninstall(string $slug): void
    {
        $module = Module::where('slug', $slug)->firstOrFail();

        $migrationsPath = base_path($module->path . '/Database/Migrations');
        if (File::isDirectory($migrationsPath)) {
            Artisan::call('migrate:rollback', [
                '--path'  => $module->path . '/Database/Migrations',
                '--force' => true,
            ]);
        }

        $module->delete();
        $this->clearCache();
    }

    /**
     * بارگذاری ماژول فعال از طریق Service Provider آن
     */
    public function load(Module $module): void
    {
        $providerClass = $this->resolveProviderClass($module);

        if ($providerClass && class_exists($providerClass)) {
            app()->register($providerClass);
        }
    }

    /**
     * بارگذاری همه ماژول‌های فعال (با cache)
     */
    public function loadActive(): void
    {
        try {
            $active = Cache::remember('active_modules', 3600, fn () => Module::active()->get());

            foreach ($active as $module) {
                $this->load($module);
            }
        } catch (\Throwable) {
            // جدول هنوز migrate نشده — در اولین اجرا نادیده می‌گیریم
        }
    }

    public function isActive(string $slug): bool
    {
        return Module::where('slug', $slug)->where('status', 'active')->exists();
    }

    public function getActive(): Collection
    {
        return Module::active()->get();
    }

    public function getAll(): Collection
    {
        return Module::all();
    }

    /** تعیین نام کامل کلاس Service Provider ماژول */
    private function resolveProviderClass(Module $module): string
    {
        $studly = Str::studly($module->slug);

        return "Modules\\{$studly}\\Providers\\{$studly}ServiceProvider";
    }

    /** بررسی وجود ماژول‌های وابسته */
    private function checkDependencies(array $dependencies): void
    {
        foreach ($dependencies as $depSlug => $version) {
            if (! $this->isActive($depSlug)) {
                throw new \RuntimeException(
                    "وابستگی [{$depSlug}] فعال نیست. ابتدا آن را نصب و فعال کنید."
                );
            }
        }
    }

    /** وضعیت ماژول مسیرها و خروجی صفحه‌های سایت را هم عوض می‌کند. */
    private function clearActivationCaches(): void
    {
        $this->clearCache();

        if (app()->routesAreCached()) {
            Artisan::call('route:clear');
        }

        \App\Support\PageCache::bump();
    }

    private function clearCache(): void
    {
        Cache::forget('active_modules');
    }
}
