<?php

namespace Modules\Translation\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * «زبانِ فهرست» در فهرست‌های ادمین — هر محتوا یک ردیف، نسخه‌های دیگرش در ستون‌های زبان.
 *
 * مدل داده‌ی ماژول «هر زبان یک رکورد» است، پس بدون این کلاس فهرست ادمین هر نوشته را به
 * تعداد زبان‌هایش تکرار می‌کرد (۱۰۰ نوشته در دو زبان = ۲۰۰ ردیف). حالا
 * فهرست پیش‌فرض فقط زبان پیش‌فرض را نشان می‌دهد و ستون‌های `translation::list-cells`
 * وضعیت بقیه‌ی زبان‌ها را؛ با `?lang=en` فهرست نسخه‌های انگلیسی و با `?lang=all` همه.
 * همان رفتار پنل Botble/Polylang.
 *
 * اتصال به هسته: `App\Support\AdminListLanguage::run()` (در provider ثبت می‌شود). کنترلر
 * فقط کوئری فهرستش را داخل آن اجرا می‌کند؛ repository/service دست نمی‌خورند.
 */
class AdminListLocale
{
    /** پارامتر آدرس فهرست. */
    public const PARAM = 'lang';

    /** مقدار «همه‌ی زبان‌ها». */
    public const ALL = 'all';

    /** شمارنده‌ی شناسه‌ی scope موقت (فراخوانی تودرتو شناسه‌ی هم را پاک نکنند). */
    private static int $seq = 0;

    /**
     * آیا فهرست‌ها تفکیک زبان دارند؟ (سایت تک‌زبانه ⇒ خیر، فهرست دقیقاً مثل قبل)
     *
     * @return bool
     */
    public static function enabled(): bool
    {
        // `module_active` هم لازم است: قلاب هسته یک static است و بعد از خاموش‌شدن ماژول
        // (یا در تست بعدی همان پردازه) سر جایش می‌ماند؛ بدون این، کوئری به جدول
        // `translation_links`ی می‌رفت که شاید اصلاً نباشد.
        return module_active('translation') && Locales::multilingual();
    }

    /**
     * کد زبانی که فهرست به آن محدود می‌شود (null = همه‌ی زبان‌ها، یا سایت تک‌زبانه).
     *
     * مقدار نامعتبر/غیرفعال به زبان پیش‌فرض برمی‌گردد، نه به «همه» — آدرس قدیمی یا
     * دستکاری‌شده نباید فهرست تکراری را برگرداند.
     *
     * @return string|null
     */
    public static function selected(): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        $value = app()->bound('request') ? (string) request()->query(self::PARAM, '') : '';

        if ($value === self::ALL) {
            return null;
        }

        return Locales::byCode($value)?->code ?? Locales::defaultCode();
    }

    /**
     * اجرای کوئری فهرست ادمین یک مدل، محدود به زبان انتخاب‌شده.
     *
     * پیاده‌سازی: یک global scope **موقت** روی همان کلاس، فقط در طول `$listing`، با همان
     * قاعده‌ی `LocaleScope::constrain()` سمت سایت (رکورد بدون پیوند = زبان پیش‌فرض).
     * شمارش صفحه‌بندی و خود ردیف‌ها هر دو داخل `$listing` اجرا می‌شوند، پس عدد «مجموع»
     * و صفحه‌ها با ردیف‌ها یکی‌اند. کوئری‌های بعدی همان درخواست (route binding، فرم‌ها)
     * دست نمی‌خورند.
     *
     * ⚠️ بازگرداندن فقط **همین** scope را برمی‌دارد، نه کل آرایه‌ی scopeها: اگر مدل دیگری
     * (مثلاً Category با eager load) برای اولین بار داخل `$listing` boot شود، scopeهای
     * خودش (SoftDeletes و …) همان‌جا ثبت می‌شوند و نباید با یک snapshot قدیمی پاک شوند.
     *
     * @template TResult
     *
     * @param  class-string<Model>  $modelClass
     * @param  Closure(): TResult  $listing
     * @return TResult
     */
    public static function run(string $modelClass, Closure $listing): mixed
    {
        $locale = self::selected();

        if ($locale === null || ! self::translatable($modelClass)) {
            return $listing();
        }

        new $modelClass;   // boot پیش از افزودن scope (boot بعدی scopeهای خودش را اضافه می‌کند)

        $id = self::class . '#' . (++self::$seq);
        $modelClass::addGlobalScope($id, fn (Builder $query) => LocaleScope::constrain($query, $locale));

        try {
            return $listing();
        } finally {
            $scopes = $modelClass::getAllGlobalScopes();
            unset($scopes[$modelClass][$id]);
            $modelClass::setAllGlobalScopes($scopes);
        }
    }

    /**
     * آیا این کلاس جزو نوع‌های ترجمه‌شدنیِ فعال است؟
     *
     * @param  class-string<Model>  $modelClass
     * @return bool
     */
    private static function translatable(string $modelClass): bool
    {
        foreach (Translatable::available() as $meta) {
            if ($meta['model'] === $modelClass) {
                return true;
            }
        }

        return false;
    }
}
