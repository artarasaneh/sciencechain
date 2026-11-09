<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سئو فاز ۲ (۲۰۲۶-۱۱-۰۹، تصمیم کاربر): «تصویر شاخص» برگه برای og:image و JSON-LD.
 * افزایشی و قابل‌تکرار (RULES.md ۴.۱۱): ستون nullable، با محافظ hasColumn.
 */
return new class extends Migration
{
    /**
     * افزودن ستون featured_image به pages.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('pages', 'featured_image')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->string('featured_image')->nullable()->after('content')->comment('تصویر شاخص (og:image)');
            });
        }
    }

    /**
     * حذف ستون.
     */
    public function down(): void
    {
        if (Schema::hasColumn('pages', 'featured_image')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropColumn('featured_image');
            });
        }
    }
};
