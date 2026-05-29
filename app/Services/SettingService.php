<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    /** مدت نگهداری cache تنظیمات: ۲۴ ساعت */
    private const TTL = 86400;

    /**
     * خواندن مقدار یک تنظیم با پشتیبانی از cache
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember("settings.key.{$key}", self::TTL, function () use ($key, $default) {
            return Setting::get($key, $default);
        });
    }

    /**
     * ذخیره مقدار یک تنظیم و پاک‌سازی cache
     */
    public function set(string $key, mixed $value): void
    {
        Setting::set($key, $value);

        // cache این key و تمام group cache ها را پاک می‌کند
        $this->clearKeyCache($key);
    }

    /**
     * خواندن تمام تنظیمات یک گروه با پشتیبانی از cache
     *
     * @return array<string, mixed>
     */
    public function getGroup(string $group): array
    {
        return Cache::remember("settings.group.{$group}", self::TTL, function () use ($group) {
            return Setting::getGroup($group)->toArray();
        });
    }

    /**
     * به‌روزرسانی دسته‌ای از تنظیمات
     * هر key را جداگانه ذخیره می‌کند تا type و group حفظ شود
     *
     * @param  array<string, mixed>  $settings  فرمت: ['key' => value, ...]
     */
    public function bulkUpdate(array $settings): void
    {
        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
            $this->clearKeyCache($key);
        }
    }

    /**
     * پاک‌سازی cache یک key و تمام cache های group
     * چون نمی‌دانیم key به کدام group تعلق دارد، همه group cache ها را پاک می‌کنیم
     */
    private function clearKeyCache(string $key): void
    {
        Cache::forget("settings.key.{$key}");

        // پاک‌سازی group cache ها: تمام group های ثبت‌شده را بازیابی و invalidate می‌کنیم
        $groups = Cache::get('settings.known_groups', []);

        foreach ($groups as $group) {
            Cache::forget("settings.group.{$group}");
        }

        // ثبت group این key برای invalidation آینده
        $setting = Setting::where('key', $key)->first();
        if ($setting && $setting->group && ! in_array($setting->group, $groups, strict: true)) {
            $groups[] = $setting->group;
            Cache::forever('settings.known_groups', $groups);
        }
    }
}
