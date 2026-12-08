<?php

namespace Database\Seeders;

use App\Models\Theme;
use App\Services\ThemeService;
use Illuminate\Database\Seeder;

class ThemeSeeder extends Seeder
{
    /**
     * قالب پایه‌ی هسته (bootstrap-classic) را ثبت و — اگر قالب دیگری فعال نیست — فعال می‌کند.
     * قالب‌های RedShop/«قالب نمایشی» از ۲۰۲۶-۱۲-۰۸ حذف شدند (مشتق قالب تجاری RedParts).
     */
    public function run(): void
    {
        $theme = Theme::firstOrCreate(
            ['slug' => ThemeService::BASE_THEME],
            [
                'name'          => 'بوت‌استرپ کلاسیک',
                'description'   => 'قالب پیش‌فرض سایت بر اساس Bootstrap 5 (self-hosted، بدون CDN).',
                'preview_image' => null,
                'is_active'     => false,
                'version'       => '1.0.0',
                'author'        => 'آرتا رسانه',
            ]
        );

        if (! Theme::where('is_active', true)->exists()) {
            $theme->update(['is_active' => true]);
        }
    }
}
