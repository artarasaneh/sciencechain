<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * عریض‌کردن `settings.value` از TEXT به LONGTEXT (۲۰۲۶-۱۱-۱۵).
 *
 * چرا اینجا و نه در هسته؟ کاربر روی هاست اشتراکیِ بدون SSH است و تنها مسیر اجرای migration برایش
 * «خودمهاجرتیِ» همین ماژول است (`SeoSelfMigrate`). این تغییر صرفاً **عریض‌تر کردن** یک ستون است:
 * افزایشی، بدون حذف داده، و برای همه‌ی تنظیمات (robots.txt و…) هم مفید.
 *
 * دلیل فنی: TEXT سقف ۶۵٬۵۳۵ **بایت** دارد؛ فارسی در UTF-8 سه بایت در هر نویسه است، یعنی حدود
 * ۲۱٬۸۰۰ نویسه. چون MySQL این سایت در حالت STRICT است، متن بلندتر «بی‌صدا بریده» نمی‌شود بلکه
 * ذخیره را با خطا می‌شکند. با LONGTEXT (۴ گیگابایت) این سقف عملاً برداشته می‌شود.
 *
 * فقط روی MySQL/MariaDB اجرا می‌شود؛ sqlite نوع ستون را آزاد می‌گیرد و نیازی ندارد.
 */
return new class extends Migration
{
    /**
     * عریض‌کردن ستون.
     */
    public function up(): void
    {
        if (! Schema::hasTable('settings') || ! Schema::hasColumn('settings', 'value')) {
            return;
        }
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        // اگر قبلاً عریض شده، دوباره کاری نکن (قابل‌تکرار — RULES.md ۴.۱۱)
        $column = DB::selectOne('SHOW COLUMNS FROM `settings` WHERE Field = ?', ['value']);
        if ($column !== null && str_contains(strtolower((string) $column->Type), 'longtext')) {
            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            $table->longText('value')->nullable()->comment('مقدار تنظیم')->change();
        });
    }

    /**
     * برگرداندن به TEXT عمداً انجام نمی‌شود: اگر مقداری بلندتر از ۶۵KB ذخیره شده باشد، باریک‌کردن
     * ستون آن را می‌بُرد. (RULES.md: هیچ migrationی نباید داده از بین ببرد.)
     */
    public function down(): void
    {
        // no-op
    }
};
