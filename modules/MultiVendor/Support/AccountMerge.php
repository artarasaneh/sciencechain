<?php

namespace Modules\MultiVendor\Support;

use App\Models\User;
use App\Support\UserMerge\UserReferences;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * جدول‌های فروشنده‌ها در ادغام دو حساب یک نفر (`users:merge` هسته) — ۲۰۲۶-۱۲-۰۸.
 *
 * هر کاربر حداکثر یک فروشگاه دارد (`vendors.user_id` یکتاست): فروشگاه حساب ادغامی به حساب ماندنیِ
 * بی‌فروشگاه می‌رود (فقط با `--force`، چون حساب فروشنده حساس است)، و اگر هر دو فروشگاه دارند ادغام
 * انجام نمی‌شود (دو فروشگاه با کالا، کمیسیون و تسویه‌ی جدا را خودکار نمی‌شود یکی کرد). نظر به فروشنده
 * که در هر دو حساب برای همان فروشنده و سفارش هست یکی می‌شود.
 */
final class AccountMerge
{
    /**
     * ثبت در رجیستری هسته (هسته‌ی قدیمیِ بی رجیستری ⇐ هیچ).
     *
     * @return void
     */
    public static function register(): void
    {
        if (! class_exists(UserReferences::class)) {
            return;
        }

        UserReferences::move('vendors', 'user_id', 'فروشگاه (فروشنده)');
        UserReferences::moveUnique('vendor_reviews', 'user_id', ['vendor_id', 'order_id'], 'نظر به فروشنده');
        UserReferences::move('vendor_payouts', 'processed_by', 'تسویه‌ی فروشنده (پردازش‌کننده)');
        UserReferences::guard('multi-vendor', static fn (User $user): ?string => self::isVendor($user) ? 'فروشنده است (فروشگاهش به حساب ماندنی می‌رود).' : null);
        UserReferences::blocker('multi-vendor', static fn (User $keep, User $drop): ?string => self::isVendor($keep) && self::isVendor($drop)
            ? 'هر دو حساب فروشگاه دارند؛ دو فروشگاه را نمی‌شود خودکار یکی کرد.'
            : null);
    }

    /**
     * @param  User  $user
     * @return bool
     */
    private static function isVendor(User $user): bool
    {
        return Schema::hasTable('vendors') && DB::table('vendors')->where('user_id', $user->getKey())->exists();
    }
}
