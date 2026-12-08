<?php

namespace Modules\Academy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * گواهی صادرشده برای یک کاربر در یک دوره.
 *
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property string $code
 * @property string|null $legacy_code
 * @property \Illuminate\Support\Carbon $issued_at
 * @property array<string, mixed>|null $snapshot
 */
class CourseCertificate extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'course_id', 'code', 'legacy_code', 'issued_at', 'snapshot'];

    /** @var array<string, string> */
    protected $casts = [
        'user_id'   => 'integer',
        'course_id' => 'integer',
        'issued_at' => 'datetime',
        'snapshot'  => 'array',
    ];

    /**
     * کاربر.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * دوره.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * پیدا کردن گواهی با شماره‌ی تازه یا شماره‌ی سامانه‌ی قبلی (گواهی‌های چاپ‌شده).
     *
     * @param  string  $code
     * @return self|null
     */
    public static function findByCode(string $code): ?self
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        return self::query()
            ->where('code', strtoupper($code))
            ->orWhere('legacy_code', $code)
            ->first();
    }

    /**
     * یک شماره‌ی تازه‌ی یکتا: ۱۰ نویسه از حروف بزرگ و رقم، بدون نویسه‌های هم‌شکل (O/0، I/1).
     *
     * @return string
     */
    public static function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }
}
