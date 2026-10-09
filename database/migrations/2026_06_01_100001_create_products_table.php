<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ساخت جدول محصولات ساده‌ی قدیمی (پیش از ماژول Shop).
     *
     * ⚠️ این جدول را با جدول `products` واقعیِ ماژول Shop
     * (`modules/Shop/Database/Migrations/..._create_products_table.php`) اشتباه نگیر —
     * آن جدول دیگری با همین اسم و schema کاملاً متفاوت (seller_id/title/is_downloadable/...)
     * است که `App\Models\Product`/33+ فایل ماژول Shop واقعاً از آن استفاده می‌کنند.
     * قبلاً هر دو اسم `products` می‌گرفتند و روی DB تازه با هم تداخل می‌کردند
     * (migrate ریشه‌ای fail می‌شد، نصب ماژول Shop هم fail می‌شد). اینجا فقط به `legacy_products`
     * تغییر نام گرفت تا تداخل نکنه — هیچ رفتار/دیتای فعلی تغییر نکرد.
     */
    public function up(): void
    {
        Schema::create('legacy_products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('نام محصول');
            $table->string('slug')->unique()->comment('اسلاگ یکتا');
            $table->string('sku')->nullable()->comment('کد محصول (SKU)');
            $table->text('description')->nullable()->comment('توضیحات محصول');
            $table->decimal('price', 10, 2)->comment('قیمت اصلی (تومان)');
            $table->decimal('sale_price', 10, 2)->nullable()->comment('قیمت تخفیف‌خورده (تومان)');
            $table->string('image')->nullable()->comment('تصویر اصلی محصول');
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('legacy_product_categories')
                ->nullOnDelete()
                ->comment('دسته‌بندی محصول');
            $table->enum('badge', ['new', 'sale', 'hot'])->nullable()->comment('برچسب محصول');
            $table->decimal('rating', 2, 1)->default(0.0)->comment('امتیاز میانگین');
            $table->unsignedInteger('reviews_count')->default(0)->comment('تعداد نظرات');
            $table->unsignedInteger('stock')->default(0)->comment('موجودی انبار');
            $table->boolean('is_active')->default(true)->comment('وضعیت فعال/غیرفعال');
            $table->timestamps();
        });
    }

    /**
     * حذف جدول محصولات
     */
    public function down(): void
    {
        Schema::dropIfExists('legacy_products');
    }
};
