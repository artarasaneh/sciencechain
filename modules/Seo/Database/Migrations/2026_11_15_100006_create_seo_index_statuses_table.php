<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول سئو ‹ «وضعیت ایندکس» (۲۰۲۶-۱۱-۱۵): آخرین پاسخ URL Inspection API سرچ کنسول برای هر آدرس سایت.
 * افزایشی و قابل‌تکرار (RULES.md ۴.۱۱). این جدول فقط کش گزارش است؛ پاک‌شدنش هیچ داده‌ی محتوایی را از بین نمی‌برد.
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('seo_index_statuses')) {
            return;
        }
        Schema::create('seo_index_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('url', 500);
            $table->char('url_hash', 40)->unique();
            // مرجع محتوا (نوشته/برگه/پروژه/...) — nullable چون آدرس‌های بایگانی مدل ندارند
            $table->nullableMorphs('subject');
            $table->string('bucket', 30)->default('unknown')->index()->comment('indexed|crawled_not_indexed|discovered_not_indexed|duplicate|excluded|error|unknown');
            $table->string('verdict', 30)->nullable()->comment('PASS|PARTIAL|FAIL|NEUTRAL');
            $table->string('coverage_state', 191)->nullable()->comment('متن وضعیت گوگل، مثل Crawled - currently not indexed');
            $table->string('robots_state', 60)->nullable();
            $table->string('indexing_state', 60)->nullable();
            $table->string('page_fetch_state', 60)->nullable();
            $table->string('google_canonical', 500)->nullable();
            $table->string('user_canonical', 500)->nullable();
            $table->timestamp('last_crawl_at')->nullable();
            $table->timestamp('checked_at')->nullable()->index();
            $table->string('error', 500)->nullable();
            $table->timestamps();
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_index_statuses');
    }
};
