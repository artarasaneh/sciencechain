<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * زبان پرداخت (۲۰۲۶-۱۱-۲۷).
 *
 * payment پیش از order ساخته می‌شود (`payments.order_id` در لحظه‌ی شروع پرداخت خالی
 * است)، پس برای ایمیل «پرداخت موفق/ناموفق» نمی‌توان به `orders.locale` تکیه کرد و
 * زبان لحظه‌ی شروع پرداخت جدا ذخیره می‌شود.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payments') || Schema::hasColumn('payments', 'locale')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->string('locale', 12)->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payments') || ! Schema::hasColumn('payments', 'locale')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
