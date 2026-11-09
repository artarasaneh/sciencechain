<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول سئو فاز ۴c (۲۰۲۶-۱۱-۰۹): ریدایرکت‌ها و مانیتور ۴۰۴. افزایشی و قابل‌تکرار (RULES.md ۴.۱۱).
 * source/path به‌صورت مسیر یکسان‌شده (بدون دامنه/کوئری، decode‌شده، حروف کوچک) + هش sha1 برای ایندکس یکتا (طول utf8mb4).
 */
return new class extends Migration
{
    /**
     * ساخت جدول‌ها.
     */
    public function up(): void
    {
        if (! Schema::hasTable('seo_redirects')) {
            Schema::create('seo_redirects', function (Blueprint $table) {
                $table->id();
                $table->string('source', 500)->comment('مسیر یکسان‌شده، مثل /old-page');
                $table->char('source_hash', 40)->unique();
                $table->string('match_type', 10)->default('exact')->comment('exact | prefix');
                $table->string('target', 1000)->nullable()->comment('مسیر یا آدرس کامل؛ null برای 410');
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->boolean('is_auto')->default(false)->comment('ساخته‌شده با تغییر نامک');
                $table->unsignedInteger('hits')->default(0);
                $table->timestamp('last_hit_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('seo_404_logs')) {
            Schema::create('seo_404_logs', function (Blueprint $table) {
                $table->id();
                $table->string('path', 500);
                $table->char('path_hash', 40)->unique();
                $table->unsignedInteger('hits')->default(1);
                $table->timestamp('first_seen_at')->nullable();
                $table->timestamp('last_seen_at')->nullable()->index();
                $table->string('last_referrer', 500)->nullable();
            });
        }
    }

    /**
     * حذف جدول‌ها (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_404_logs');
        Schema::dropIfExists('seo_redirects');
    }
};
