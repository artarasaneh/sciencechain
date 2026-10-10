<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `legacy_product_categories` هیچ‌وقت ستون `order_column` نداشته، در حالی که
     * `resources/views/components/theme/headers/classic-1.blade.php` (کامپوننت `<x-theme.header />`ی
     * پایه، قبل از override تم — تم فعال `bootstrap-classic` خودش این کامپوننت را override می‌کند و
     * در حالت عادی هیچ‌وقت صدا زده نمی‌شود، ولی اگر override برداشته شود یا جایی مستقیم این کامپوننت
     * ریشه صدا زده شود، هنوز کد واقعی/زنده‌ایست) با `App\Models\ProductCategory::orderBy('order_column')`
     * به آن ارجاع می‌دهد و با `Column not found: 1054` ۵۰۰ می‌داد. عیناً همون ستون `categories`/`pages`
     * (`integer('order_column')->default(0)`) اضافه می‌شود تا این مسیر هم واقعاً درست باشد.
     */
    public function up(): void
    {
        // محافظت دوم (علاوه بر migration قبلی که rename رو انجام می‌ده): روی یک DB که به هر
        // دلیل دیگه‌ای هنوز legacy_product_categories نداره، این migration به‌جای fail فقط
        // بی‌اثر skip می‌شه — همون الگوی Schema::hasColumn محافظتیِ PageSeeder در این پروژه.
        if (! Schema::hasTable('legacy_product_categories') || Schema::hasColumn('legacy_product_categories', 'order_column')) {
            return;
        }
        Schema::table('legacy_product_categories', function (Blueprint $table) {
            $table->integer('order_column')->default(0)->comment('ترتیب نمایش');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('legacy_product_categories') || ! Schema::hasColumn('legacy_product_categories', 'order_column')) {
            return;
        }
        Schema::table('legacy_product_categories', function (Blueprint $table) {
            $table->dropColumn('order_column');
        });
    }
};
