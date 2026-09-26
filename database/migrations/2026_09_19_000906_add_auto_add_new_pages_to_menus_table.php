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
