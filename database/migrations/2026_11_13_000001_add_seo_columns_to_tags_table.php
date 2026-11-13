<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * برچسب‌های وبلاگ ‹ عنوان و توضیحات سئوی اختصاصی (۲۰۲۶-۱۱-۱۳) — هم‌ارز ستون‌های meta_* دسته‌بندی‌ها.
 * افزایشی و nullable: برچسب بدون مقدار همان رفتار قبلی را دارد («برچسب: نام» / «مطالب با برچسب نام»).
 */
return new class extends Migration
{
    /**
     * افزودن ستون‌ها.
     */
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            if (! Schema::hasColumn('tags', 'meta_title')) {
                $table->string('meta_title')->nullable()->after('color');
            }
            if (! Schema::hasColumn('tags', 'meta_description')) {
                $table->string('meta_description')->nullable()->after('meta_title');
            }
        });
    }

    /**
     * حذف ستون‌ها.
     */
    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            foreach (['meta_description', 'meta_title'] as $col) {
                if (Schema::hasColumn('tags', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
