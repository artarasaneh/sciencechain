<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تنظیمات مشترک هر نمونه‌ی ویجت (پنهان کردن عنوان، حذف کانتینر،
     * وسط‌چین/مخفی در موبایل، استایل کانتینر) — مستقل از `content` که
     * فقط محتوای اصلیِ هر نوع ویجته.
     */
    public function up(): void
    {
        Schema::table('widgets', function (Blueprint $table) {
            $table->json('settings')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('widgets', function (Blueprint $table) {
            $table->dropColumn('settings');
        });
    }
};
