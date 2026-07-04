<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * فاز ۳ — پشتیبانی از «فروشگاه اصلی» (primary store): سایتی که مستقیم توسط
 * ادمین مدیریت می‌شود، هرگز از handshake/API عبور نمی‌کند و در نتیجه نه
 * site_id دارد نه secret_key_hash. چون این سایت هیچ فروشنده خارجی‌ای ندارد
 * (بخش D اسپک: «هیچ کاربر فروشنده‌ای به یک سایت manual متصل نیست»)، user_id
 * هم باید nullable شود.
 *
 * تغییر nullable روی ستون‌های موجود با ALTER TABLE خام انجام می‌شود چون
 * doctrine/dbal نصب نیست — همان الگوی
 * 2026_07_04_090003_add_merge_event_types_to_agg_sync_logs_table.php
 * (بدون آن، Schema::table()->column()->change() با خطا مواجه می‌شود).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agg_sites', function (Blueprint $table) {
            $table->enum('connection_type', ['api', 'manual'])->default('api')->after('user_id')
                ->comment('api = فروشندگان خارجی از طریق TouchVers (handshake+HMAC)؛ manual = فروشگاه مدیریت‌شده توسط ادمین، بدون هیچ تماس API ای');
            $table->boolean('is_primary_store')->default(false)->after('connection_type')
                ->comment('دقیقاً یک سایت می‌تواند true باشد — enforcement در AggregatorSiteService::createManualSite(), نه صرفاً یک قرارداد در دیتابیس');
        });

        DB::statement('ALTER TABLE agg_sites MODIFY user_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE agg_sites MODIFY site_id VARCHAR(255) NULL');
        DB::statement('ALTER TABLE agg_sites MODIFY secret_key_hash TEXT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE agg_sites MODIFY secret_key_hash TEXT NOT NULL');
        DB::statement('ALTER TABLE agg_sites MODIFY site_id VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE agg_sites MODIFY user_id BIGINT UNSIGNED NOT NULL');

        Schema::table('agg_sites', function (Blueprint $table) {
            $table->dropColumn(['connection_type', 'is_primary_store']);
        });
    }
};
