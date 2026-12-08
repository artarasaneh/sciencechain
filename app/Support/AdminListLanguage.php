<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * نقطه‌ی اتصال «فهرست ادمین به تفکیک زبان» — بدون ماژول چندزبانگی بی‌اثر.
 *
 * چرا: در سایت چندزبانه هر زبان یک رکورد جداست، پس فهرست ادمین (نوشته‌ها، محصولات، …)
 * هر محتوا را به تعداد زبان‌هایش تکرار می‌کرد. ماژول چندزبانگی با `scopeUsing()` یک
 * محدودکننده ثبت می‌کند که کوئری فهرست را به زبانِ انتخاب‌شده در فهرست محدود می‌کند؛
 * نسخه‌های دیگر به‌جای ردیف جدا، در «ستون‌های زبان» همان ردیف دیده می‌شوند.
 *
 * کنترلرها فقط کوئری فهرستشان را داخل `run()` اجرا می‌کنند — repository و service
 * هیچ تغییری لازم ندارند و بدون ماژول، `run()` همان نتیجه‌ی قبلی را می‌دهد.
 */
final class AdminListLanguage
{
    /** @var (callable(class-string<Model>, Closure): mixed)|null */
    private static $scoper = null;

    /**
     * ثبت محدودکننده (ماژول چندزبانگی؛ null = حذف).
     *
     * @param  (callable(class-string<Model>, Closure): mixed)|null  $scoper
     * @return void
     */
    public static function scopeUsing(?callable $scoper): void
    {
        self::$scoper = $scoper;
    }

    /**
     * اجرای کوئری فهرست ادمین یک مدل، محدود به زبانی که مدیر در فهرست انتخاب کرده.
     *
     * @template TResult
     *
     * @param  class-string<Model>  $modelClass
     * @param  Closure(): TResult  $listing  باید کوئری را **داخل** خودش اجرا کند (مثلاً paginate)
     * @return TResult
     */
    public static function run(string $modelClass, Closure $listing): mixed
    {
        return self::$scoper !== null ? (self::$scoper)($modelClass, $listing) : $listing();
    }
}
