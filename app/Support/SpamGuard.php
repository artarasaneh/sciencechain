<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

/**
 * محافظ ضد اسپم فرم‌های عمومی — ۲۰۲۶-۱۱-۱۶.
 *
 * ── سه لایه ─────────────────────────────────────────────────────────────────
 * ۱. **honeypot** — یک فیلد مخفی که کاربر واقعی هرگز پر نمی‌کند ولی ربات‌های
 *    خودکار معمولاً همه‌ی فیلدها را پر می‌کنند. اسم فیلد عمداً `website` است،
 *    همان چیزی که `Modules\Shop\...\QuestionController` از قبل استفاده می‌کرد —
 *    الگوی موجود پروژه، نه اختراع تازه.
 * ۲. **تله‌ی زمانی** — یک مُهر زمانِ امضاشده داخل فرم. ارسالِ زیر چند ثانیه یعنی
 *    فرم با اسکریپت پر شده، نه با دست. امضا با `APP_KEY` است تا ربات نتواند
 *    خودش یک مُهر قدیمی بسازد.
 * ۳. **کپچای ریاضی** (اختیاری، کلید در «تنظیمات ‹ عمومی») — وقتی اسپم از دو
 *    لایه‌ی اول رد شد. عمداً **self-hosted** است: پروژه اجازه‌ی CDN ندارد
 *    (`CLAUDE.md` ‹ ممنوعات مطلق) و سرویس‌های خارجی مثل reCAPTCHA از ایران
 *    قابل اتکا نیستند — اگر اسکریپتشان باز نشود، فرم کاملاً از کار می‌افتد.
 *
 * محدودیت نرخ (throttle) لایه‌ی چهارم است ولی جای آن در تعریف مسیر است، نه اینجا.
 *
 * ⚠️ `tripped()` عمداً **ساکت** است: به ربات نمی‌گوییم کدام لایه گرفتش.
 */
class SpamGuard
{
    /** نام فیلد honeypot (هم‌خوان با Shop\QuestionController). */
    public const HONEYPOT = 'website';

    /**
     * استایل پنهان‌سازی honeypot (۲۰۲۶-۱۲-۰۸). display:none نیست چون بعضی ربات‌ها فیلد
     * display:none را رد می‌کنند؛ و left:-9999px هم نیست چون در صفحه‌ی RTL سرریز به چپ
     * قابل‌اسکرول است و ~۱۰هزار پیکسل عرض اضافه می‌ساخت (scrollWidth صفحه = ۱۱۵۸۹ در نمایشگر ۱۶۰۰).
     */
    public const HONEYPOT_STYLE = 'position:absolute;width:1px;height:1px;margin:-1px;padding:0;border:0;overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);white-space:nowrap';

    /** نام فیلد مُهر زمان امضاشده. */
    public const TIMESTAMP = '_ts';

    /** کمینه‌ی ثانیه‌ی لازم بین باز شدن فرم و ارسال آن. */
    private const MIN_SECONDS = 3;

    /** سقف عمر یک فرم باز (ثانیه) — جلوی replay کردن یک مُهر قدیمی را می‌گیرد. */
    private const MAX_SECONDS = 86400;

    /** کلید سشن کپچاها. */
    private const CAPTCHA_SESSION = 'spam_guard_captcha';

    // -------------------------------------------------------------------------
    // honeypot + تله‌ی زمانی
    // -------------------------------------------------------------------------

    /**
     * مُهر زمانِ امضاشده برای گذاشتن در فرم.
     */
    public static function timestamp(): string
    {
        return self::timestampFor(time());
    }

    /**
     * همان مُهر، برای یک لحظه‌ی دلخواه. `time()` با `travel()` لاراول جابه‌جا
     * نمی‌شود، پس تست‌ها برای ساختن یک مُهر «به‌اندازه‌ی کافی قدیمی» به این نیاز
     * دارند — بدون اینکه فرمول امضا در تست تکرار (و شکننده) شود.
     */
    public static function timestampFor(int $time): string
    {
        $t = (string) $time;

        return $t . '.' . self::sign($t);
    }

    /**
     * آیا این درخواست بوی ربات می‌دهد؟ (honeypot پر شده یا خیلی سریع ارسال شده)
     */
    public static function tripped(Request $request): bool
    {
        if (filled($request->input(self::HONEYPOT))) {
            return true;
        }

        $raw = (string) $request->input(self::TIMESTAMP, '');

        // فرم‌هایی که هنوز این فیلد را ندارند (یا کشِ قدیمی) نباید بشکنند:
        // نبودِ مُهر عمداً «رد نشده» حساب می‌شود، نه ربات.
        if ($raw === '') {
            return false;
        }

        [$t, $sig] = array_pad(explode('.', $raw, 2), 2, '');

        if (! ctype_digit($t) || ! hash_equals(self::sign($t), (string) $sig)) {
            return true;   // مُهر دست‌کاری‌شده
        }

        $age = time() - (int) $t;

        return $age < self::MIN_SECONDS || $age > self::MAX_SECONDS;
    }

    /**
     * امضای HMAC مُهر زمان با کلید اپ.
     */
    private static function sign(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }

    // -------------------------------------------------------------------------
    // کپچای ریاضی
    // -------------------------------------------------------------------------

    /**
     * کلید «تنظیمات ‹ عمومی ‹ کپچای فرم‌ها». پیش‌فرض خاموش — دو لایه‌ی اول
     * نامرئی‌اند و برای اکثر سایت‌ها کافی‌اند؛ کپچا اصطکاک واقعی دارد.
     */
    public static function captchaEnabled(): bool
    {
        return filter_var(Setting::get('form_captcha_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * یک پرسش تازه بساز و پاسخش را در سشن نگه دار.
     *
     * @return array{id:string, question:string}
     */
    public static function issueCaptcha(): array
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $id = bin2hex(random_bytes(8));

        $bag = self::captchaBag();
        $bag[$id] = ['answer' => $a + $b, 'at' => time()];

        // فقط ۱۰ پرسش آخر نگه داشته می‌شود تا سشن باد نکند
        $bag = array_slice($bag, -10, null, true);
        Session::put(self::CAPTCHA_SESSION, $bag);

        return [
            'id'       => $id,
            'question' => sprintf('%s + %s = ؟', JalaliDate::faDigits((string) $a), JalaliDate::faDigits((string) $b)),
        ];
    }

    /**
     * پاسخ کپچا درست است؟ (وقتی کپچا خاموش است، همیشه true)
     */
    public static function captchaPassed(Request $request): bool
    {
        if (! self::captchaEnabled()) {
            return true;
        }

        $id  = (string) $request->input('captcha_id', '');
        $bag = self::captchaBag();

        if ($id === '' || ! isset($bag[$id])) {
            return false;
        }

        $expected = (int) $bag[$id]['answer'];
        $given    = self::toLatinDigits((string) $request->input('captcha_answer', ''));

        // هر پرسش یک‌بار مصرف است — جلوی ارسال پشت‌سرهم با یک پاسخ را می‌گیرد
        unset($bag[$id]);
        Session::put(self::CAPTCHA_SESSION, $bag);

        return $given !== '' && ctype_digit($given) && (int) $given === $expected;
    }

    /**
     * @return array<string, array{answer:int, at:int}>
     */
    private static function captchaBag(): array
    {
        $bag = Session::get(self::CAPTCHA_SESSION, []);

        return is_array($bag) ? $bag : [];
    }

    /**
     * ارقام فارسی/عربی ⇒ لاتین (کاربر ممکن است با کیبورد فارسی تایپ کند).
     */
    public static function toLatinDigits(string $s): string
    {
        return trim(strtr($s, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]));
    }
}
