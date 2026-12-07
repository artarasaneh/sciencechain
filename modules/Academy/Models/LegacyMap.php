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
 */
class LegacyMap extends Model
{
    public const UPDATED_AT = null;

    /** @var string */
    protected $table = 'academy_legacy_map';

    /** @var list<string> */
    protected $fillable = ['source', 'entity', 'legacy_id', 'local_id'];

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
     * ثبت یا به‌روزرسانی نگاشت.
     *
     * @param  string  $source
     * @param  string  $entity
     * @param  int  $legacyId
     * @param  int  $localId
     * @return void
     */
    public static function remember(string $source, string $entity, int $legacyId, int $localId): void
    {
        self::query()->updateOrCreate(
            ['source' => $source, 'entity' => $entity, 'legacy_id' => $legacyId],
            ['local_id' => $localId]
        );
    }
}
