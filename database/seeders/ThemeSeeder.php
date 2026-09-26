<?php

namespace Database\Seeders;

use App\Models\Theme;
use Illuminate\Database\Seeder;

class ThemeSeeder extends Seeder
{
    public function run(): void
    {
        Theme::firstOrCreate(
            ['slug' => 'default-shop'],
            [
                'name'          => 'Red Shop',
                'description'   => 'قالب فروشگاهی RedShop — طراحی و توسعه توسط تیم آرتا رسانه',
                'preview_image' => null,
                'is_active'     => true,
                'version'       => '1.0.0',
                'author'        => 'آرتا رسانه',
            ]
        );

        // قالب دوم — صرفاً برای اثبات این‌که مکانیزم فعال/غیرفعال‌سازی کامل
        // قالب (resources/themes/{slug}/views + assets) واقعاً کار می‌کند؛
        // طراحی مستقلی نیست، غیرفعال باقی می‌ماند مگر کاربر صراحتاً فعالش کند.
        Theme::firstOrCreate(
            ['slug' => 'demo-theme'],
            [
                'name'          => 'قالب نمایشی (تست تعویض)',
                'description'   => 'قالب دوم برای تست واقعی مکانیزم تعویض قالب — صفحه‌ی اول را با محتوای متفاوت override می‌کند.',
                'preview_image' => null,
                'is_active'     => false,
                'version'       => '1.0.0',
                'author'        => 'آرتا رسانه',
            ]
        );
    }
}
