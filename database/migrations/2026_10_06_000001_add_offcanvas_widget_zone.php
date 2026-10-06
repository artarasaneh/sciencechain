<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ناحیه‌ی ابزارک «بوم خاموش» — ابزارک‌هایش داخل پنل المان «نوار کناری بوم
 * خاموش» (سربرگ‌ساز قالب bootstrap-classic) زیر منو نمایش داده می‌شوند.
 * idempotent: سایت‌های موجود (دیپلوی بدون seeder) هم این ردیف را می‌گیرند.
 */
return new class extends Migration
{
    /**
     * ساخت ردیف ناحیه اگر وجود ندارد.
     */
    public function up(): void
    {
        if (DB::table('widget_zones')->where('name', 'offcanvas')->exists()) {
            return;
        }

        DB::table('widget_zones')->insert([
            'name' => 'offcanvas',
            'label' => 'بوم خاموش',
            'description' => 'ابزارک‌های پنل «نوار کناری بوم خاموش» در سربرگ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * حذف ردیف ناحیه (تخصیص ابزارک‌ها با cascade کلید خارجی پاک می‌شوند).
     */
    public function down(): void
    {
        DB::table('widget_zones')->where('name', 'offcanvas')->delete();
    }
};
