<?php

namespace App\Support;

/**
 * هش رمزهای منتقل‌شده از وردپرس — ۲۰۲۶-۱۲-۰۷.
 *
 * چرا: کاربری که از وردپرس آمده (مستقیم، یا مثل ساینس‌چین از راه Rocket LMS) هش `$P$…` دارد
 * (phpass قابل‌حمل: MD5 تکراری) یا از وردپرس ۶.۸ به بعد `$wp$2y$…`. هَشر bcrypt لاراول ۱۱ با
 * `hashing.bcrypt.verify` (پیش‌فرض روشن) روی هر هش غیر bcrypt استثنای RuntimeException می‌دهد ⇒ ورود
 * چنین کاربری خطای ۵۰۰ می‌داد. این کلاس فقط «می‌سنجد»؛ تبدیل به bcrypt در اولین ورود موفق کار
 * `App\Auth\LegacyAwareUserProvider` است.
 *
 * رفتار همان `wp_check_password()` وردپرس است (شاخه‌ی master، خوانده‌شده ۲۰۲۶-۱۲-۰۷):
 * - رمز پیش از سنجش trim می‌شود، چون `wp_authenticate()` و `wp_hash_password()` هر دو trim می‌کنند.
 * - رمز بلندتر از ۴۰۹۶ بایت رد می‌شود (سقف خود وردپرس؛ جلوی حلقه‌ی MD5 روی ورودی بزرگ را هم می‌گیرد).
 * - MD5 خام (۳۲ نویسه) و `$H$` (phpBB) عمداً پذیرفته نمی‌شوند: در داده‌ی واقعی نبودند و پذیرفتن هر
 *   رشته‌ی ۳۲ نویسه‌ای به‌عنوان MD5 بی‌دلیل در را باز می‌کند.
 *
 * ⚠️ درج هش قدیمی فقط با کوئری خام (`DB::table('users')`) یا `setRawAttributes()`: cast `hashed` مدل
 * User رشته‌ی `$P$…` را «هش‌نشده» می‌بیند و دوباره bcrypt می‌کند ⇒ رمز کاربر برای همیشه از دست می‌رود.
 */
final class LegacyPasswords
{
    /** الفبای base64 مخصوص phpass (ترتیبش با base64 استاندارد فرق دارد) */
    private const ITOA64 = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    /** سقف طول رمز؛ همان عدد `wp_check_password()` */
    public const MAX_PASSWORD_BYTES = 4096;

    /**
     * آیا هش از خانواده‌ی وردپرس است، سالم یا خراب؟
     *
     * فقط پیشوند دیده می‌شود: هش خراب با پیشوند وردپرسی هم باید «رمز نادرست» بدهد، نه خطای ۵۰۰.
     *
     * @param  string|null  $hash
     * @return bool
     */
    public static function isLegacy(?string $hash): bool
    {
        return $hash !== null && (str_starts_with($hash, '$P$') || str_starts_with($hash, '$wp$'));
    }

    /**
     * رمز را با هش وردپرسی می‌سنجد.
     *
     * @param  string  $password  رمز همان‌طور که کاربر وارد کرده
     * @param  string  $hash      هش ذخیره‌شده
     * @return bool
     */
    public static function check(#[\SensitiveParameter] string $password, string $hash): bool
    {
        $password = self::normalize($password);

        if (strlen($password) > self::MAX_PASSWORD_BYTES) {
            return false;
        }

        if (str_starts_with($hash, '$P$')) {
            return hash_equals($hash, self::phpass($password, $hash));
        }

        if (str_starts_with($hash, '$wp$')) {
            // وردپرس ۶.۸+: bcrypt روی base64(HMAC-SHA384) تا رمز بلندتر از ۷۲ بایت هم کامل حساب شود
            $prehashed = base64_encode(hash_hmac('sha384', $password, 'wp-sha384', true));

            return password_verify($prehashed, substr($hash, 3));
        }

        return false;
    }

    /**
     * رمز را به همان شکلی درمی‌آورد که وردپرس هش کرده بود: trim دو طرف.
     *
     * هش تازه‌ی bcrypt هم باید از همین شکل ساخته شود؛ وگرنه کاربری که یک بار با فاصله‌ی اضافه وارد
     * شده، دفعه‌ی بعد با رمز درستش رد می‌شود.
     *
     * @param  string  $password
     * @return string
     */
    public static function normalize(#[\SensitiveParameter] string $password): string
    {
        return trim($password);
    }

    /**
     * `crypt_private()` کلاس PasswordHash (wp-includes/class-phpass.php) برای هش `$P$`.
     *
     * روی هش نامعتبر `*0` برمی‌گرداند که با هیچ هش ذخیره‌شده‌ای برابر نمی‌شود.
     *
     * @param  string  $password
     * @param  string  $setting  هش ذخیره‌شده؛ ۱۲ نویسه‌ی اولش شناسه، تعداد تکرار و نمک است
     * @return string
     */
    private static function phpass(#[\SensitiveParameter] string $password, string $setting): string
    {
        $failure = '*0';

        if (strlen($setting) !== 34) {
            return $failure;
        }

        // نویسه‌ی چهارم = لگاریتم دوی تعداد تکرار ('B' یعنی ۲ به توان ۱۳)؛ بازه‌ی مجاز phpass ۷ تا ۳۰
        $countLog2 = strpos(self::ITOA64, $setting[3]);
        if ($countLog2 === false || $countLog2 < 7 || $countLog2 > 30) {
            return $failure;
        }

        $count = 1 << $countLog2;
        $salt = substr($setting, 4, 8);

        $hash = md5($salt . $password, true);
        do {
            $hash = md5($hash . $password, true);
        } while (--$count);

        return substr($setting, 0, 12) . self::encode64($hash, 16);
    }

    /**
     * base64 مخصوص phpass (بیت‌های کم‌ارزش اول)؛ `encode64()` همان کلاس.
     *
     * @param  string  $input
     * @param  int     $count  تعداد بایت‌هایی که کد می‌شوند
     * @return string
     */
    private static function encode64(string $input, int $count): string
    {
        $output = '';
        $i = 0;

        do {
            $value = ord($input[$i++]);
            $output .= self::ITOA64[$value & 0x3f];
            if ($i < $count) {
                $value |= ord($input[$i]) << 8;
            }
            $output .= self::ITOA64[($value >> 6) & 0x3f];
            if ($i++ >= $count) {
                break;
            }
            if ($i < $count) {
                $value |= ord($input[$i]) << 16;
            }
            $output .= self::ITOA64[($value >> 12) & 0x3f];
            if ($i++ >= $count) {
                break;
            }
            $output .= self::ITOA64[($value >> 18) & 0x3f];
        } while ($i < $count);

        return $output;
    }
}
