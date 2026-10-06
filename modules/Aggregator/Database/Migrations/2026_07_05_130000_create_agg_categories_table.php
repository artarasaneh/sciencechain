<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_categories', function (Blueprint $table) {
            // شناسه عمداً auto-increment معمولی است، اما دستور import-category-tree
            // مقدار id را صریحاً برابر همان id منبع (Botble، ۱ تا ۱۴۳) درج می‌کند تا
            // pivot دیتای فاز ۵ (ec_product_category_product) بدون جدول ترجمه قابل استفاده بماند
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('agg_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('image')->nullable()->comment('لینک کامل تصویر — hotlink، طبق همان الگوی image_url محصولات');
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_categories');
    }
};
