<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * اتصال نویسنده‌ی نوشته‌ها به صفحه‌ی تیم (۲۰۲۶-۱۱-۱۴): «معرفی کوتاه» برای جعبه‌ی نویسنده‌ی پایین نوشته و «ایمیل حساب
 * نویسنده» برای پیدا کردن عضو از روی ایمیل کاربر (نمایش داده نمی‌شود؛ ایمیل تماس عمومی جداست).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->string('short_bio', 300)->nullable()->after('description');
            $table->string('user_email')->nullable()->index()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->dropIndex(['user_email']);
            $table->dropColumn(['short_bio', 'user_email']);
        });
    }
};
