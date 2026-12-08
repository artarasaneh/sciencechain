<?php

namespace Modules\Academy\Import;

use App\Support\UserMerge\UserMerger;
use Illuminate\Support\Facades\DB;

/**
 * ایمیل کاربران سایت تازه ⇐ شناسه‌ی حسابشان، برای پیدا کردن «همان شخص» در ورود داده — ۲۰۲۶-۱۲-۰۸.
 *
 * حسابی که با `users:merge` در حساب دیگری ادغام شده غیرفعال است ولی ایمیلش سر جایش می‌ماند؛ ردیف
 * قدیمی‌ای که همان ایمیل را دارد باید به حساب ماندنی برسد، نه به حساب غیرفعال.
 */
final class SiteEmails
{
    /**
     * @return array<string, int> ایمیل کوچک ⇐ شناسه‌ی کاربر (حساب ماندنی برای حساب ادغام‌شده)
     */
    public static function map(): array
    {
        $owners = class_exists(UserMerger::class) ? UserMerger::mergedOwners() : [];
        $emails = [];
        foreach (DB::table('users')->get(['id', 'email']) as $user) {
            $id = (int) $user->id;
            $emails[mb_strtolower(trim((string) $user->email))] = $owners[$id] ?? $id;
        }

        return $emails;
    }
}
