<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول سئو (فاز ۴a، ۲۰۲۶-۱۱-۰۹): داده‌ی سئوی اضافه‌ی هر نوشته/برگه (polymorphic). عنوان و توضیحات سئو عمداً اینجا
 * نیستند — همان ستون‌های meta_title/meta_description خودِ posts/pages (تصمیم کاربر: با غیرفعال‌کردن ماژول چیزی گم نشود).
 */
return new class extends Migration
{
    /**
     * ساخت جدول seo_meta.
     */
    public function up(): void
    {
        if (Schema::hasTable('seo_meta')) {
            return;
        }
        Schema::create('seo_meta', function (Blueprint $table) {
            $table->id();
            $table->string('seoable_type', 100);
            $table->unsignedBigInteger('seoable_id');
            $table->string('focus_keyword', 191)->nullable()->comment('کلمه کلیدی کانونی');
            $table->string('canonical', 500)->nullable()->comment('آدرس canonical دلخواه (خالی = خودکار)');
            $table->boolean('robots_noindex')->default(false);
            $table->boolean('robots_nofollow')->default(false);
            $table->string('og_title', 191)->nullable();
            $table->string('og_description', 300)->nullable();
            $table->string('og_image', 255)->nullable()->comment('مسیر نسبی دیسک public');
            $table->unsignedTinyInteger('score')->nullable()->comment('امتیاز سئو ۰..۱۰۰، آخرین ذخیره');
            $table->timestamps();
            $table->unique(['seoable_type', 'seoable_id']);
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
