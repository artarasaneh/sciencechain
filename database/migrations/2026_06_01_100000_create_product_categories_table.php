<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ساخت جدول دسته‌بندی‌های محصولات
     */
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('نام دسته‌بندی');
            $table->string('slug')->unique()->comment('اسلاگ یکتا');
            $table->text('description')->nullable()->comment('توضیحات دسته‌بندی');
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('product_categories')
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
        Schema::dropIfExists('product_categories');
    }
};
