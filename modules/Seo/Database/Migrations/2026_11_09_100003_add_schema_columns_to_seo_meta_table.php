<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول سئو فاز ۴d (۲۰۲۶-۱۱-۰۹): تب «اسکیما» — نوع schema.org صفحه + سؤال‌وجواب (FAQ). افزایشی (RULES.md ۴.۱۱).
 */
return new class extends Migration
{
    /**
     * افزودن ستون‌ها.
     */
    public function up(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            if (! Schema::hasColumn('seo_meta', 'schema_type')) {
                $table->string('schema_type', 40)->nullable()->after('og_image')->comment('خالی = پیش‌فرض (BlogPosting / WebPage)');
            }
            if (! Schema::hasColumn('seo_meta', 'faq')) {
                $table->json('faq')->nullable()->after('schema_type')->comment('[{q, a}, ...]');
            }
        });
    }

    /**
     * حذف ستون‌ها.
     */
    public function down(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            foreach (['faq', 'schema_type'] as $col) {
                if (Schema::hasColumn('seo_meta', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
