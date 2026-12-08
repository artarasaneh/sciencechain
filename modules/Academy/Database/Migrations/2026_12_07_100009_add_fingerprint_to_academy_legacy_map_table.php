<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): اثر انگشت ردیف مبدأ در نگاشت شناسه‌ها.
 *
 * ورود نهایی روز تعویض روی همان دیتابیسی اجرا می‌شود که ورودهای آزمایشی در آن انجام شده، پس
 * واردکننده باید بفهمد ردیف مبدأ از دفعه‌ی قبل عوض شده یا نه (مثلاً کاربری که در این فاصله
 * رمزش را در سایت قدیمی عوض کرده). پیچیدن هر هش وردپرسی حدود ربع ثانیه طول می‌کشد؛ بدون این
 * ستون هر اجرای دوباره همه‌ی هزاران هش را از نو می‌پیچید.
 */
return new class extends Migration
{
    /**
     * افزودن ستون.
     */
    public function up(): void
    {
        if (! Schema::hasTable('academy_legacy_map') || Schema::hasColumn('academy_legacy_map', 'fingerprint')) {
            return;
        }
        Schema::table('academy_legacy_map', function (Blueprint $table) {
            $table->string('fingerprint', 64)->nullable()->after('local_id')->comment('sha256 بخش‌های مهم ردیف مبدأ');
        });
    }

    /**
     * حذف ستون.
     */
    public function down(): void
    {
        if (Schema::hasTable('academy_legacy_map') && Schema::hasColumn('academy_legacy_map', 'fingerprint')) {
            Schema::table('academy_legacy_map', function (Blueprint $table) {
                $table->dropColumn('fingerprint');
            });
        }
    }
};
