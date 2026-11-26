<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * زبان‌های سایت. زبان پیش‌فرض همیشه پیشوند خالی دارد ⇒ آدرس‌های فعلی سایت (که ممکن است
 * سال‌ها ایندکس شده باشند) هرگز عوض نمی‌شوند؛ هر زبان دیگر زیر پیشوند خودش می‌آید.
 *
 * migration با hasTable/hasColumn محافظت شده (RULES.md ۴.۱۱) تا اجرای دوباره روی سایت
 * مشتری بی‌خطر باشد.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('translation_languages')) {
            Schema::create('translation_languages', function (Blueprint $table) {
                $table->id();
                // کد کوتاه زبان (fa, en, ar, …) — کلید یکتای زبان در کل سیستم
                $table->string('code', 12)->unique();
                // پیشوند آدرس؛ خالی = بدون پیشوند (فقط زبان پیش‌فرض)
                $table->string('url_prefix', 24)->default('');
                $table->string('name', 100);                 // نام نمایشی در پنل (مثلاً «انگلیسی»)
                $table->string('native_name', 100)->nullable(); // نام زبان به خودِ آن زبان (English)
                $table->string('locale', 24)->default('');   // لوکال لاراول/PHP (fa_IR, en_US)
                $table->string('hreflang', 24)->default(''); // مقدار تگ hreflang (fa-IR, en, en-US)
                $table->string('direction', 3)->default('rtl'); // rtl | ltr
                $table->string('flag', 8)->nullable();       // ایموجی پرچم (نمایش در سوییچر)
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('order_column')->default(0);
                $table->timestamps();

                $table->index(['is_active', 'order_column']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_languages');
    }
};
