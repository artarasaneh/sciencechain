<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول سئو ‹ تب «اسکیما» (۲۰۲۶-۱۱-۱۳): عنوان دلخواه بلوک «سؤالات متداول» + سطح تیتر هر سؤال.
 * افزایشی و nullable (RULES.md ۴.۱۱): خالی ⇒ همان «سؤالات متداول» (h2) و سؤال‌های h3 قبلی.
 */
return new class extends Migration
{
    /**
     * افزودن ستون‌ها.
     */
    public function up(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            if (! Schema::hasColumn('seo_meta', 'faq_title')) {
                $table->string('faq_title', 191)->nullable()->after('faq')->comment('خالی = «سؤالات متداول»');
            }
            if (! Schema::hasColumn('seo_meta', 'faq_heading')) {
                $table->string('faq_heading', 4)->nullable()->after('faq_title')->comment('h3..h6؛ خالی = h3');
            }
        });
    }

    /**
     * حذف ستون‌ها.
     */
    public function down(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            foreach (['faq_heading', 'faq_title'] as $col) {
                if (Schema::hasColumn('seo_meta', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
