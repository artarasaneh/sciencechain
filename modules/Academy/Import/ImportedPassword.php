<?php

namespace Modules\Academy\Import;

use App\Support\LegacyPasswords;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * هش رمزی که برای حساب واردشده در ستون رمز نوشته می‌شود — ۲۰۲۶-۱۲-۰۷.
 *
 * - bcrypt (`$2y$`…)، هش وردپرس ۶.۸ (`$wp$`) و هش پیچیده (`$wpb$`) همان‌طور می‌مانند.
 * - هش phpass وردپرس (`$P$`) داخل bcrypt پیچیده می‌شود (`LegacyPasswords::wrap()`) تا چکیده‌ی MD5
 *   در دیتابیس نماند؛ اولین ورود موفق آن را bcrypt ساده می‌کند. هزینه همان هزینه‌ی bcrypt تنظیمات
 *   است (۱۲ ⇐ حدود ربع ثانیه برای هر هش)، پس اجرای آزمایشی نمی‌پیچد و فقط می‌شمارد.
 * - چیز دیگر (خالی یا الگوریتم ناشناخته) ⇐ رمز تصادفی؛ صاحب حساب باید «فراموشی رمز» بزند.
 *
 * هش خام را باید بیرون از cast `hashed` مدل کاربر نوشت (`setRawAttributes`)، وگرنه دوباره هش می‌شود.
 */
final class ImportedPassword
{
    /**
     * @param  string|null  $hash  هش مبدأ
     * @param  ImportReport  $report
     * @param  bool  $dryRun
     * @return string
     */
    public static function hash(?string $hash, ImportReport $report, bool $dryRun = false): string
    {
        $hash = trim((string) $hash);

        if (preg_match('/^\$2[aby]\$\d{2}\$/', $hash) === 1 || str_starts_with($hash, '$wp$') || str_starts_with($hash, LegacyPasswords::WRAPPED_PREFIX)) {
            $report->add('رمز', 'bcrypt یا وردپرس جدید (همان‌طور)');

            return $hash;
        }

        if (str_starts_with($hash, '$P$')) {
            $report->add('رمز', 'وردپرسی (داخل bcrypt پیچیده شد)');

            return $dryRun ? '$2y$04$' . str_repeat('.', 53) : LegacyPasswords::wrap($hash, (int) config('hashing.bcrypt.rounds', 12));
        }

        $report->add('رمز', 'بدون رمز قابل‌استفاده (باید «فراموشی رمز» بزند)');

        return Hash::make(Str::random(40));
    }

    /**
     * اثر انگشت هش مبدأ، تا اجرای دوباره فقط وقتی رمز در مبدأ عوض شده دوباره بپیچد.
     *
     * @param  string|null  $hash
     * @return string
     */
    public static function fingerprint(?string $hash): string
    {
        return hash('sha256', trim((string) $hash));
    }
}
