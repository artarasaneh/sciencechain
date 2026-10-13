<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // محافظ تکرار (RULES.md ۴.۱۱): روی سایت الفانتا شاپ این ستون از یک
        // migration هم‌معنا با نام فایل دیگر (2026_09_20_000001_...، خارج از
        // گیت) از قبل ساخته شده بود ولی این نام در جدول migrations ثبت نبود →
        // «Duplicate column» و توقف کل migrate. اگر ستون هست، فقط ثبت شود.
        if (Schema::hasColumn('menus', 'auto_add_new_pages')) {
            return;
        }

        Schema::table('menus', function (Blueprint $table) {
            // «افزودن خودکار برگه‌های رده‌بالا به این فهرست» — چون جدول
            // واقعی `pages` اصلاً ستون parent_id/سلسله‌مراتب نداره (هر
            // برگه‌ای همیشه «رده‌بالا»ست)، این یعنی: هر برگه‌ی منتشرشده‌ی
            // جدید خودکار به این فهرست اضافه بشه.
            $table->boolean('auto_add_new_pages')->default(false)->after('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn('auto_add_new_pages');
        });
    }
};
