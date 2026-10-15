<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «عمومی ‹ پیغام کوکی» — ثبت ناشناس هر انتخاب رضایت کوکی (اثبات رضایت، GDPR ماده ۷):
     * شناسه‌ی تصادفی مرورگر، دسته‌های پذیرفته، نسخه‌ی تنظیمات، hash ِ IP (نه خود IP). App\Support\CookieConsent
     * محافظت‌شده با hasTable (RULES.md ۴.۱۱).
     */
    public function up(): void
    {
        if (Schema::hasTable('cookie_consents')) {
            return;
        }

        Schema::create('cookie_consents', function (Blueprint $table) {
            $table->id();
            $table->string('consent_id', 64)->index();
            $table->json('categories');
            $table->string('action', 16);
            $table->unsignedInteger('version')->default(1);
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cookie_consents');
    }
};
