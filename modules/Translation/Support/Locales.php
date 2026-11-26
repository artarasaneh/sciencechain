<?php

namespace Modules\Translation\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Translation\Models\Language;
use Throwable;

/**
 * رجیستری زبان‌های سایت + زبان جاری درخواست.
 *
 * تنها منبع حقیقت برای «چه زبان‌هایی داریم» و «الان کدام زبانیم». همه‌جای ماژول (middleware،
 * scope سراسری، hreflang، سوییچر، پنل) از همین کلاس می‌خواند تا یک رفتار واحد داشته باشیم.
 *
 * نکته‌ی مهم: وقتی سایت فقط یک زبان دارد، همه‌ی توابع این کلاس رفتار «تک‌زبانه» می‌دهند
 * (پیشوند خالی، بدون hreflang، بدون scope) ⇒ نصب ماژول روی سایت موجود هیچ چیزی را عوض نمی‌کند.
 */
class Locales
{
    /** کلید کش فهرست زبان‌ها. */
    public const CACHE_KEY = 'translation_languages_active';

    /** کلید attribute درخواست برای زبان جاری. */
    public const REQUEST_ATTR = 'translation_locale';

    /** @var Collection<int, Language>|null حافظه‌ی درخواست‌محور */
    private static ?Collection $memo = null;

    /** @var Language|null زبان جاری (مستقل از request، برای کانتکست کنسول/تست) */
    private static ?Language $current = null;

    /**
     * همه‌ی زبان‌های فعال، به ترتیب نمایش.
     *
     * @return Collection<int, Language>
     */
    public static function all(): Collection
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        try {
            // ⚠️ فقط **آرایه‌ی خام ستون‌ها** کش می‌شود، نه آبجکت Eloquent: کش‌کردن مدل، یک شیء
            // سنگین با کانکشن/رویدادها را در کش می‌گذارد و ابزارهایی که محتوای کش را dump
            // می‌کنند (مثل Debugbar در محیط توسعه) با آن حافظه را تمام می‌کنند.
            $rows = Cache::remember(self::CACHE_KEY, 3600, fn () => Language::query()->active()->get()
                ->map(fn (Language $l) => $l->getAttributes())->all());
            self::$memo = Language::hydrate(is_array($rows) ? $rows : [])->values();
        } catch (Throwable) {
            // جدول هنوز ساخته نشده (نصب تازه / وسط migrate)
            self::$memo = new Collection;
        }

        return self::$memo;
    }

    /**
     * آیا سایت واقعاً چندزبانه است؟ (بیش از یک زبان فعال)
     */
    public static function multilingual(): bool
    {
        return self::all()->count() > 1;
    }

    /**
     * زبان پیش‌فرض سایت (اولین زبان اگر هیچ‌کدام پیش‌فرض نبود).
     */
    public static function default(): ?Language
    {
        $all = self::all();

        return $all->firstWhere('is_default', true) ?? $all->first();
    }

    /**
     * کد زبان پیش‌فرض — fallback به config('app.locale').
     */
    public static function defaultCode(): string
    {
        return self::default()?->code ?? (string) (config('app.locale') ?: 'fa');
    }

    /**
     * یافتن زبان با کد.
     */
    public static function byCode(?string $code): ?Language
    {
        if ($code === null || $code === '') {
            return null;
        }

        return self::all()->firstWhere('code', $code);
    }

    /**
     * یافتن زبان با پیشوند آدرس (پیشوند خالی هرگز match نمی‌شود).
     */
    public static function byPrefix(?string $prefix): ?Language
    {
        if ($prefix === null || $prefix === '') {
            return null;
        }

        return self::all()->first(fn (Language $l) => $l->url_prefix !== '' && $l->url_prefix === $prefix);
    }

    /**
     * همه‌ی پیشوندهای غیرخالی زبان‌ها (برای تشخیص سریع در middleware).
     *
     * @return array<int, string>
     */
    public static function prefixes(): array
    {
        return self::all()->pluck('url_prefix')->filter(fn ($p) => $p !== '')->values()->all();
    }

    /**
     * زبان جاری درخواست (پیش‌فرض: زبان پیش‌فرض سایت).
     */
    public static function current(): ?Language
    {
        if (self::$current !== null) {
            return self::$current;
        }

        return self::default();
    }

    /**
     * کد زبان جاری.
     */
    public static function currentCode(): string
    {
        return self::current()?->code ?? self::defaultCode();
    }

    /**
     * آیا زبان جاری همان زبان پیش‌فرض است؟
     */
    public static function onDefault(): bool
    {
        return self::currentCode() === self::defaultCode();
    }

    /**
     * ثبت زبان جاری (از middleware، یا در تست/کنسول).
     */
    public static function setCurrent(?Language $language): void
    {
        self::$current = $language;

        if ($language !== null) {
            app()->setLocale($language->code);
            request()?->attributes->set(self::REQUEST_ATTR, $language->code);
        }
    }

    /**
     * پیشوند آدرس زبان جاری (خالی برای زبان پیش‌فرض).
     */
    public static function currentPrefix(): string
    {
        return (string) (self::current()?->url_prefix ?? '');
    }

    /**
     * اجرای یک بستار در کانتکست یک زبان دیگر، بدون دست‌زدن به لوکال اپ یا attribute درخواست.
     *
     * کاربرد اصلی: ساخت آدرس یک محتوا در زبانی غیر از زبان جاری (`route()` پیشوند را از
     * همین `self::$current` می‌خواند) — مثل ساخت لینک‌های hreflang و سوییچر زبان.
     *
     * @template T
     * @param  Language|null  $language
     * @param  callable():T  $callback
     * @return T
     */
    public static function using(?Language $language, callable $callback): mixed
    {
        $previous = self::$current;
        self::$current = $language ?? self::default();

        try {
            return $callback();
        } finally {
            self::$current = $previous;
        }
    }

    /**
     * صفر کردن وضعیت درخواست‌محور (حافظه‌ی فهرست زبان‌ها و زبان جاری) **بدون** دست‌زدن به کش.
     *
     * در ابتدای هر درخواست صدا زده می‌شود تا در پردازه‌های ماندگار (Octane، worker صف، اجرای
     * تست‌ها در یک پردازه) وضعیت درخواست قبلی نشت نکند.
     *
     * @return void
     */
    public static function resetRequestState(): void
    {
        self::$memo = null;
        self::$current = null;
    }

    /**
     * خالی‌کردن حافظه‌ها — بعد از تغییر زبان‌ها در پنل، و در تست‌ها.
     */
    public static function flush(): void
    {
        self::$memo = null;
        self::$current = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // درایور کش در دسترس نیست — بی‌اهمیت
        }
    }
}
