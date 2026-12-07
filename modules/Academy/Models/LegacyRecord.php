<?php

namespace Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ردیفی از سامانه‌ی قبلی که عمداً وارد نشد (کنارگذاشته، ادغام‌شده یا حذف‌شده در مبدأ)، تا بعداً
 * بازگرداندنی باشد؛ یا ردیفی که منتظر صاحبش است (`no_owner`: فروش و گواهی حساب واردنشده، و سفارشی
 * که وارد شد ولی حسابش نه) تا `academy:legacy-restore` آن را به حساب بازگردانده برساند. هش رمز هرگز
 * در `payload` نیست.
 *
 * @property int $id
 * @property string $source
 * @property string $entity
 * @property int $legacy_id
 * @property string $reason
 * @property int|null $merged_into
 * @property array<string, mixed> $payload
 */
class LegacyRecord extends Model
{
    /** کنار گذاشته شد (مثلاً حساب بی‌استفاده) */
    public const REASON_SKIPPED = 'skipped';

    /** در حساب دیگری ادغام شد */
    public const REASON_MERGED = 'merged';

    /** در خود مبدأ حذف‌شده بود */
    public const REASON_DELETED = 'deleted';

    /** صاحبش (حساب) وارد نشده بود؛ با بازگرداندن همان حساب به آن می‌رسد */
    public const REASON_NO_OWNER = 'no_owner';

    /** ستون‌های رمز و توکن که هرگز نگه داشته نمی‌شوند (Rocket و وردپرس) */
    public const SECRET_KEYS = ['password', 'remember_token', 'user_pass', 'user_activation_key', 'session_tokens'];

    /** @var string */
    protected $table = 'academy_legacy_records';

    /** @var list<string> */
    protected $fillable = ['source', 'entity', 'legacy_id', 'reason', 'merged_into', 'payload'];

    /** @var array<string, string> */
    protected $casts = [
        'legacy_id'   => 'integer',
        'merged_into' => 'integer',
        'payload'     => 'array',
    ];

    /**
     * ثبت یا به‌روزرسانی یک ردیف کنارگذاشته.
     *
     * @param  string  $source
     * @param  string  $entity
     * @param  int  $legacyId
     * @param  string  $reason
     * @param  array<string, mixed>  $payload  ستون‌های SECRET_KEYS دور ریخته می‌شوند
     * @param  int|null  $mergedInto
     * @return void
     */
    public static function keep(string $source, string $entity, int $legacyId, string $reason, array $payload, ?int $mergedInto = null): void
    {
        $payload = array_diff_key($payload, array_flip(self::SECRET_KEYS));

        self::query()->updateOrCreate(
            ['source' => $source, 'entity' => $entity, 'legacy_id' => $legacyId],
            ['reason' => $reason, 'merged_into' => $mergedInto, 'payload' => $payload]
        );
    }
}
