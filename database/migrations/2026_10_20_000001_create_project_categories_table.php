<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «پروژه‌ها ‹ دسته‌بندی» — taxonomy مستقل خودِ پروژه‌ها (تصمیم کاربر ۲۰۲۶-۱۰-۲۰)، دقیقاً مثل
 * `categories` (وبلاگ) و `product_categories` (ماژول Shop) که هرکدام جدول مستقل خودشان را دارند؛
 * عمداً بدون `parent_id` (تصمیم کاربر: تخت/بدون زیردسته).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable()->comment('توضیحات دسته‌بندی');
            $table->string('meta_title')->nullable()->comment('عنوان متا');
            $table->string('meta_description')->nullable()->comment('توضیحات متا');
            $table->integer('order_column')->default(0)->comment('ترتیب نمایش');
            $table->boolean('is_active')->default(true)->comment('وضعیت فعال بودن');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_categories');
    }
};
