<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): دسته‌های دوره.
 *
 * جدا از `categories` هسته، چون آن جدول فقط مال نوشته‌هاست و ستون «نوع» ندارد. هم‌الگوی
 * product_categories و project_categories.
 */
return new class extends Migration
{
    /**
     * ساخت جدول (اجرای دوباره بی‌خطر است — RULES.md ۴.۱۱).
     */
    public function up(): void
    {
        if (Schema::hasTable('course_categories')) {
            return;
        }
        Schema::create('course_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->string('name');
            // نامک عیناً با همان حروف بزرگ/کوچک سامانه‌ی قبلی ذخیره می‌شود (آدرس بدون ریدایرکت)
            $table->string('slug', 191)->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable()->comment('مسیر نسبی دیسک public');
            $table->string('meta_title', 191)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->integer('order_column')->default(0);
            $table->boolean('is_active')->default(true);
            // شناسه در سامانه‌ی قبلی؛ ورود دوباره‌ی داده همان ردیف را به‌روز می‌کند
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('course_categories');
    }
};
