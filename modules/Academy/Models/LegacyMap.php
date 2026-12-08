<?php

namespace Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * نگاشت شناسه‌ی سامانه‌ی قبلی به شناسه‌ی تازه برای جدول‌های هسته و ماژول‌های دیگر
 * (کاربر، سفارش، نوشته، …). ورود دوباره‌ی داده با همین جدول ردیف تکراری نمی‌سازد.
 *
 * @property int $id
 * @property string $source
 * @property string $entity
 * @property int $legacy_id
 * @property int $local_id
 * @property string|null $fingerprint sha256 ردیف مبدأ در آخرین ورود (برای تشخیص تغییر)
 */
class LegacyMap extends Model
{
    public const UPDATED_AT = null;

    /** @var string */
    protected $table = 'academy_legacy_map';

    /** @var list<string> */
    protected $fillable = ['source', 'entity', 'legacy_id', 'local_id', 'fingerprint'];

    /** @var array<string, string> */
    protected $casts = [
        'legacy_id' => 'integer',
        'local_id'  => 'integer',
    ];

    /**
     * شناسه‌ی تازه‌ی یک رکورد قدیمی، یا null اگر هنوز وارد نشده.
     *
     * @param  string  $source
     * @param  string  $entity
     * @param  int  $legacyId
     * @return int|null
     */
    public static function localId(string $source, string $entity, int $legacyId): ?int
    {
        $id = self::query()
            ->where('source', $source)
            ->where('entity', $entity)
            ->where('legacy_id', $legacyId)
            ->value('local_id');

        return $id === null ? null : (int) $id;
    }

    /**
     * ثبت یا به‌روزرسانی نگاشت. اثر انگشت null مقدار قبلی را نگه می‌دارد.
     *
     * @param  string  $source
     * @param  string  $entity
     * @param  int  $legacyId
     * @param  int  $localId
     * @param  string|null  $fingerprint
     * @return void
     */
    public static function remember(string $source, string $entity, int $legacyId, int $localId, ?string $fingerprint = null): void
    {
        self::query()->updateOrCreate(
            ['source' => $source, 'entity' => $entity, 'legacy_id' => $legacyId],
            ['local_id' => $localId] + ($fingerprint !== null ? ['fingerprint' => $fingerprint] : [])
        );
    }

    /**
     * همه‌ی نگاشت‌های یک نوع، یکجا (برای ورود هزاران ردیف بدون یک کوئری برای هر کدام).
     *
     * @param  string  $source
     * @param  string  $entity
     * @return array<int, array{local_id: int, fingerprint: string|null}> شناسه‌ی قدیمی ⇐ نگاشت
     */
    public static function allFor(string $source, string $entity): array
    {
        $map = [];
        foreach (self::query()->where('source', $source)->where('entity', $entity)->get(['legacy_id', 'local_id', 'fingerprint']) as $row) {
            $map[$row->legacy_id] = ['local_id' => $row->local_id, 'fingerprint' => $row->fingerprint];
        }

        return $map;
    }
}
