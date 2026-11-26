<?php

namespace Modules\Translation\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * ساخت «نسخه‌ی زبان دیگر» یک محتوا.
 *
 * نسخه‌ی تازه یک رکورد **واقعی** از همان مدل است (کپی کامل، نه یک ردیف ترجمه) — دلیل اصلی
 * انتخاب این مدل داده: چیدمان آرت‌منتور (`config`/`builder_data`)، متای ماژول سئو،
 * قیمت/موجودی/تصاویر فروشگاه و هر فیلد ماژول آینده، بدون یک خط کد اضافه روی نسخه‌ی
 * ترجمه هم کار می‌کنند. مدیر فقط متن‌ها را ترجمه می‌کند، نه چیدمان را از نو می‌سازد.
 *
 * نسخه‌ی تازه همیشه **پیش‌نویس** است (اگر مدل ستون status داشته باشد) تا صفحه‌ی ترجمه‌نشده
 * به‌اشتباه منتشر و ایندکس نشود.
 */
class ContentDuplicator
{
    /**
     * فیلدهایی که هرگز کپی نمی‌شوند (مقدار هر نسخه مستقل است).
     *
     * @var array<int, string>
     */
    private const SKIP = ['view_count', 'views_count', 'published_at', 'scheduled_at'];

    /**
     * رابطه‌های many-to-many که در صورت وجود کپی می‌شوند (و در صورت امکان به نسخه‌ی
     * ترجمه‌شده‌ی خودشان نقشه می‌خورند).
     *
     * @var array<int, string>
     */
    private const PIVOTS = ['tags', 'categories'];

    /**
     * رابطه‌های one-to-many که کپی می‌شوند (تصاویر محصول، آیتم‌های ابزارک، …).
     *
     * @var array<int, string>
     */
    private const CHILDREN = ['images', 'items'];

    /**
     * ساخت نسخه‌ی یک محتوا در زبان مقصد و پیوندش به همان گروه ترجمه.
     *
     * @param  Model  $source
     * @param  string  $locale  کد زبان مقصد
     * @return Model نسخه‌ی تازه
     *
     * @throws RuntimeException وقتی نوع محتوا ترجمه‌شدنی نیست یا ترجمه از قبل وجود دارد
     */
    public static function translate(Model $source, string $locale): Model
    {
        if (Translatable::keyOf($source) === null) {
            throw new RuntimeException('این نوع محتوا ترجمه‌شدنی نیست.');
        }
        if (Locales::byCode($locale) === null) {
            throw new RuntimeException('زبان مقصد فعال نیست.');
        }
        if (TranslationLinks::translation($source, $locale) !== null) {
            throw new RuntimeException('ترجمه‌ی این محتوا در این زبان از قبل وجود دارد.');
        }

        return DB::transaction(function () use ($source, $locale) {
            $group = TranslationLinks::ensureGroup($source, TranslationLinks::localeOf($source));

            $copy = $source->replicate(self::SKIP);

            if (Schema::hasColumn($source->getTable(), 'slug')) {
                $copy->slug = self::slug((string) ($source->slug ?? ''), $locale);
            }
            if (Schema::hasColumn($source->getTable(), 'status')) {
                $copy->status = 'draft';
            }
            // دسته‌ی نوشته: اگر خودش ترجمه دارد، نسخه‌ی هم‌زبان را می‌گیرد
            if (Schema::hasColumn($source->getTable(), 'category_id') && $source->category_id) {
                $copy->category_id = self::mapId(\App\Models\Category::class, (int) $source->category_id, $locale);
            }
            if (Schema::hasColumn($source->getTable(), 'parent_id') && $source->parent_id) {
                $copy->parent_id = self::mapId($source::class, (int) $source->parent_id, $locale);
            }

            $copy->save();

            TranslationLinks::attach($copy, $locale, $group);

            self::copyPivots($source, $copy, $locale);
            self::copyChildren($source, $copy);

            return $copy;
        });
    }

    /**
     * نامک پیش‌فرض نسخه‌ی تازه: `نامک-کدزبان` (مدیر بعداً نامک واقعیِ آن زبان را می‌گذارد).
     *
     * یکتایی در فضای آدرس مشترک را خودِ هسته تضمین می‌کند
     * (`App\Models\Concerns\HasGlobalPermalink` با پسوند ‎-2‎, ‎-3‎ …).
     *
     * @param  string  $slug
     * @param  string  $locale
     * @return string
     */
    public static function slug(string $slug, string $locale): string
    {
        $slug = trim($slug);

        return $slug === '' ? $locale : $slug . '-' . $locale;
    }

    /**
     * شناسه‌ی نسخه‌ی هم‌زبانِ یک رکورد مرتبط (اگر ترجمه نشده باشد، همان شناسه‌ی اصلی).
     *
     * @param  class-string<Model>  $class
     * @param  int  $id
     * @param  string  $locale
     * @return int
     */
    private static function mapId(string $class, int $id, string $locale): int
    {
        if (! class_exists($class)) {
            return $id;
        }

        $row = $class::query()->withoutGlobalScopes()->find($id);
        if (! $row instanceof Model) {
            return $id;
        }

        $translated = TranslationLinks::translation($row, $locale);

        return $translated !== null ? (int) $translated->getKey() : $id;
    }

    /**
     * کپی رابطه‌های many-to-many (برچسب/دسته) با نقشه‌کردن به نسخه‌ی هم‌زبان.
     *
     * @param  Model  $source
     * @param  Model  $copy
     * @param  string  $locale
     * @return void
     */
    private static function copyPivots(Model $source, Model $copy, string $locale): void
    {
        foreach (self::PIVOTS as $relation) {
            if (! method_exists($source, $relation)) {
                continue;
            }

            try {
                $related = $source->{$relation}()->withoutGlobalScopes()->get();
                $ids = $related
                    ->map(fn (Model $r) => (int) (TranslationLinks::translation($r, $locale)?->getKey() ?? $r->getKey()))
                    ->unique()->values()->all();

                if ($ids !== []) {
                    $copy->{$relation}()->sync($ids);
                }
            } catch (\Throwable) {
                // رابطه‌ای با همین نام ولی از نوع دیگر — بی‌خیالش
            }
        }
    }

    /**
     * کپی رکوردهای فرزند (تصاویر محصول، آیتم‌های ابزارک).
     *
     * @param  Model  $source
     * @param  Model  $copy
     * @return void
     */
    private static function copyChildren(Model $source, Model $copy): void
    {
        foreach (self::CHILDREN as $relation) {
            if (! method_exists($source, $relation)) {
                continue;
            }

            try {
                $query = $source->{$relation}();
                if (! $query instanceof \Illuminate\Database\Eloquent\Relations\HasMany) {
                    continue;
                }

                foreach ($query->get() as $child) {
                    $childCopy = $child->replicate();
                    $childCopy->{$query->getForeignKeyName()} = $copy->getKey();
                    $childCopy->save();
                }
            } catch (\Throwable) {
                // رابطه‌ی ناسازگار — نسخه‌ی ترجمه بدون آن ساخته می‌شود
            }
        }
    }
}
