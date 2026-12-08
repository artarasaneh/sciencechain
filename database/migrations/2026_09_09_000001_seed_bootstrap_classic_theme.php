<?php

use App\Models\Theme;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Theme::firstOrCreate(
            ['slug' => 'bootstrap-classic'],
            [
                'name'          => 'بوت‌استرپ کلاسیک',
                'description'   => 'قالب پیش‌فرض سایت بر اساس المان‌های Bootstrap 5 — فاز اول: هدر، فوتر و صفحه‌ی اول. بقیه‌ی صفحات (فروشگاه، وبلاگ، دسته‌بندی، جستجو) در فازهای بعدی به این قالب اضافه می‌شوند و تا آن زمان با همان محتوای فعلی (بدون استایل قالب قدیمی) نمایش داده می‌شوند.',
                'preview_image' => null,
                'is_active'     => false,
                'version'       => '1.0.0',
                'author'        => 'آرتا رسانه',
            ]
        );
    }

    public function down(): void
    {
        // قالب RedShop که قبلاً اینجا دوباره فعال می‌شد از ۲۰۲۶-۱۲-۰۸ از هسته حذف شده است؛
        // بدون رکورد هم ThemeService همین قالب را از روی پوشه‌اش به‌عنوان قالب پایه برمی‌گرداند.
        Theme::where('slug', 'bootstrap-classic')->delete();
    }
};
