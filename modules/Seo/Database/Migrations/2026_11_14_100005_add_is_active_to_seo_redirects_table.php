<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول سئو ‹ ریدایرکت‌ها (۲۰۲۶-۱۱-۱۴): کلید «فعال/غیرفعال» هر ریدایرکت.
 * افزایشی و قابل‌تکرار (RULES.md ۴.۱۱): پیش‌فرض true ⇒ همه‌ی ریدایرکت‌های قبلی بدون تغییر رفتار فعال می‌مانند.
 */
return new class extends Migration
{
    /**
     * افزودن ستون.
     */
    public function up(): void
    {
        if (! Schema::hasTable('seo_redirects')) {
            return; // جدول با migration فاز ۴c ساخته می‌شود (ترتیب تاریخ تضمین‌شده است)
        }
        Schema::table('seo_redirects', function (Blueprint $table) {
            if (! Schema::hasColumn('seo_redirects', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('is_auto')->comment('غیرفعال = ریدایرکت اعمال نمی‌شود');
            }
        });
    }

    /**
     * حذف ستون.
     */
    public function down(): void
    {
        if (Schema::hasTable('seo_redirects') && Schema::hasColumn('seo_redirects', 'is_active')) {
            Schema::table('seo_redirects', fn (Blueprint $table) => $table->dropColumn('is_active'));
        }
    }
};
