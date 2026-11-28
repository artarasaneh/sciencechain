<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * زبان سفارش (۲۰۲۶-۱۱-۲۷).
 *
 * ایمیل‌های سفارش/پرداخت از صف `notifications` فرستاده می‌شوند، پس در لحظه‌ی ارسال
 * `app()->getLocale()` زبان **کارگر صف** است نه زبان مشتری. زبان لحظه‌ی ثبت سفارش
 * اینجا ذخیره می‌شود تا ایمیل در همان زبان ساخته شود.
 *
 * nullable است: سفارش‌های قبلی `null` می‌مانند و به زبان پیش‌فرض سایت می‌افتند.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders') || Schema::hasColumn('orders', 'locale')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('locale', 12)->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'locale')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
