<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * توضیحات اختصاصی هر متغیر محصول.
 *
 * بازسازی مایگریشنی که روی هاست (الفانتا شاپ) اجرا شده بود ولی هرگز وارد گیت نشد؛ نام فایل عمداً
 * دقیقاً همان است تا روی دیتابیس‌هایی که از قبل این ستون را دارند (و این مایگریشن در جدول
 * migrations ثبت شده) دوباره اجرا نشود. گارد hasColumn برای دیتابیس‌هایی است که ستون را دارند
 * ولی رکورد مایگریشن را نه (قانون ۴.۱۱ RULES.md).
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        if (Schema::hasColumn('product_variations', 'description')) {
            return;
        }

        Schema::table('product_variations', function (Blueprint $table) {
            $table->longText('description')->nullable()->after('images');
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        if (! Schema::hasColumn('product_variations', 'description')) {
            return;
        }

        Schema::table('product_variations', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
