<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ⚠️ رفع ریشه‌ای یک باگ واقعی که در DBهای قدیمی‌تر (migrate شده قبل از ۲۰۲۶-۱۰-۰۹) باعث
     * می‌شه migrationهای بعدی روی `legacy_products`/`legacy_product_categories` با
     * «Table ... doesn't exist» fail کنن:
     *
     * تغییر نام این دو جدول (products→legacy_products, product_categories→legacy_product_categories،
     * ۲۰۲۶-۱۰-۰۹) با ادیت مستقیم محتوای همون دو migration قدیمی انجام شده بود، نه با یک migration
     * جدید. Laravel migrationها رو فقط با نام فایل ردیابی می‌کنه، نه محتوا — پس روی هر DBای که
     * قبل از اون تاریخ یک‌بار migrate شده بود، آن دو migration قدیمی از قبل «Ran» علامت خورده‌ن و
     * Laravel هیچ‌وقت دوباره اجراشون نمی‌کنه، یعنی جدول‌ها هنوز با اسم قدیمی (`products`/
     * `product_categories`) روی دیسک می‌مونن، نه اسم جدید — دقیقاً همون چیزی که باعث خطای
     * «Table 'legacy_product_categories' doesn't exist» می‌شه.
     *
     * این migration آن حالت رو تشخیص می‌ده و فقط در همون حالت rename واقعی می‌زنه — کاملاً
     * بی‌اثر روی: (الف) DBهایی که از قبل اسم درست رو دارن، (ب) جدول‌های واقعیِ ماژول Shop که
     * هم‌نام‌ان ولی schema کاملاً متفاوتی دارن (تشخیص با وجود/غیبت ستون‌های امضا — `name` برای
     * ریشه، `title`/`seller_id` برای Shop؛ `order_column` فقط در نسخه‌ی Shop هست).
     */
    public function up(): void
    {
        if (
            ! Schema::hasTable('legacy_product_categories')
            && Schema::hasTable('product_categories')
            && Schema::hasColumn('product_categories', 'name')
            && ! Schema::hasColumn('product_categories', 'order_column')
        ) {
            Schema::rename('product_categories', 'legacy_product_categories');
        }

        if (
            ! Schema::hasTable('legacy_products')
            && Schema::hasTable('products')
            && Schema::hasColumn('products', 'name')
            && ! Schema::hasColumn('products', 'seller_id')
        ) {
            Schema::rename('products', 'legacy_products');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('legacy_products') && ! Schema::hasTable('products')) {
            Schema::rename('legacy_products', 'products');
        }

        if (Schema::hasTable('legacy_product_categories') && ! Schema::hasTable('product_categories')) {
            Schema::rename('legacy_product_categories', 'product_categories');
        }
    }
};
