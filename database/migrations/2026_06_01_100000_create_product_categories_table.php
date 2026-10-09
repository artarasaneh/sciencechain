<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ساخت جدول دسته‌بندی‌های محصولاتِ ساده‌ی قدیمی (پیش از ماژول Shop).
     *
     * ⚠️ مثل legacy_products (ر.ک. 2026_06_01_100001_create_products_table.php): ماژول Shop
     * یک جدول دیگه با همین اسم `product_categories` و schema متفاوت دارد
     * (`modules/Shop/Database/Migrations/..._create_product_categories_table.php`) که روی DB
     * تازه با این جدول تداخل می‌کرد (نصب ماژول Shop fail می‌شد). اینجا به `legacy_product_categories`
     * تغییر نام گرفت — `App\Models\ProductCategory` هم همراهش آپدیت شد.
     */
    public function up(): void
    {
        Schema::create('legacy_product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('نام دسته‌بندی');
            $table->string('slug')->unique()->comment('اسلاگ یکتا');
            $table->text('description')->nullable()->comment('توضیحات دسته‌بندی');
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('legacy_product_categories')
                ->nullOnDelete()
                ->comment('دسته‌بندی والد');
            $table->timestamps();
        });
    }

    /**
     * حذف جدول دسته‌بندی‌های محصولات
     */
    public function down(): void
    {
        Schema::dropIfExists('legacy_product_categories');
    }
};
