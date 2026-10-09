<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * قبلاً در database/migrations/ (ریشه) بود — به اینجا منتقل شد چون `views_count` فقط توسط
 * `Modules\Shop\Models\Product` استفاده می‌شه (ر.ک. ShopController::show/ReportService) و
 * ستون `is_downloadable` که این migration بعدش قرار می‌گیره هم فقط در جدول واقعی products
 * همین ماژول هست، نه در جدول قدیمی `legacy_products` (ر.ک. app/Models/Product.php).
 * جابه‌جایی این فایل، migration فعلیِ هیچ DB موجودی رو دوباره اجرا نمی‌کنه (ردیابی Laravel
 * بر اساس همین اسم فایله، نه مسیرش).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('views_count')->default(0)->after('is_downloadable')->comment('تعداد بازدید صفحه محصول');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('views_count');
        });
    }
};
