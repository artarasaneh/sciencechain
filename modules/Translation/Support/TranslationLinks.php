<?php

namespace Modules\Translation\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Translation\Models\Language;
use Modules\Translation\Models\TranslationLink;

/**
 * مدیریت «گروه ترجمه»: اینکه یک رکورد محتوا به چه زبانی است و نسخه‌های دیگرش کدام‌اند.
 *
 * قاعده‌ی داده (مهم برای سایت‌های موجود): رکورد بدون ردیف پیوند = زبان پیش‌فرض. پس نصب
 * ماژول روی سایتی با هزاران نوشته، هیچ ردیفی نمی‌سازد و هیچ چیزی را عوض نمی‌کند؛ ردیف
 * پیوند فقط وقتی ساخته می‌شود که مدیر واقعاً برای یک محتوا ترجمه اضافه کند.
 */
class TranslationLinks
{
    /** @var array<string, TranslationLink|false> حافظه‌ی درخواست‌محور */
    private static array $memo = [];

    /**
     * ردیف پیوند یک رکورد (null اگر نداشته باشد).
     *
     * @param  Model  $model
     * @return TranslationLink|null
     */
    public static function linkOf(Model $model): ?TranslationLink
    {
        $cacheKey = $model->getMorphClass() . ':' . $model->getKey();

        if (! array_key_exists($cacheKey, self::$memo)) {
            self::$memo[$cacheKey] = TranslationLink::query()
                ->where('translatable_type', $model->getMorphClass())
                ->where('translatable_id', $model->getKey())
                ->first() ?? false;
        }

        $link = self::$memo[$cacheKey];

        return $link === false ? null : $link;
    }

    /**
     * کد زبان یک رکورد (زبان پیش‌فرض وقتی پیوند ندارد).
     *
     * @param  Model  $model
     * @return string
     */
    public static function localeOf(Model $model): string
    {
        return self::linkOf($model)?->locale ?? Locales::defaultCode();
    }

    /**
     * شناسه‌ی گروه ترجمه‌ی یک رکورد (null اگر هنوز در هیچ گروهی نیست).
     *
     * @param  Model  $model
     * @return string|null
     */
    public static function groupOf(Model $model): ?string
    {
        return self::linkOf($model)?->group_uuid;
    }

    /**
     * اطمینان از اینکه رکورد در یک گروه ترجمه هست؛ اگر نبود، گروه تازه با زبان دلخواه
     * (پیش‌فرض: زبان پیش‌فرض سایت) می‌سازد و شناسه‌ی گروه را برمی‌گرداند.
     *
     * @param  Model  $model
     * @param  string|null  $locale
     * @return string
     */
    public static function ensureGroup(Model $model, ?string $locale = null): string
    {
        $link = self::linkOf($model);
        if ($link !== null) {
            return $link->group_uuid;
        }

        $group = (string) Str::uuid();
        self::attach($model, $locale ?? Locales::defaultCode(), $group);

        return $group;
    }

    /**
     * ثبت/به‌روزرسانی پیوند یک رکورد.
     *
     * @param  Model  $model
     * @param  string  $locale
     * @param  string|null  $group
     * @return TranslationLink
     */
    public static function attach(Model $model, string $locale, ?string $group = null): TranslationLink
    {
        $link = TranslationLink::query()->updateOrCreate(
            ['translatable_type' => $model->getMorphClass(), 'translatable_id' => $model->getKey()],
            ['locale' => $locale, 'group_uuid' => $group ?? (string) Str::uuid()]
        );

        self::$memo = [];

        return $link;
    }

    /**
     * جدا کردن یک رکورد از گروه ترجمه‌اش (رکورد خودش دست‌نخورده می‌ماند).
     *
     * @param  Model  $model
     * @return void
     */
    public static function detach(Model $model): void
    {
        TranslationLink::query()
            ->where('translatable_type', $model->getMorphClass())
            ->where('translatable_id', $model->getKey())
            ->delete();

        self::$memo = [];
    }

    /**
     * همه‌ی نسخه‌های هم‌گروه یک رکورد (شامل خودش)، به تفکیک کد زبان.
     *
     * @param  Model  $model
     * @return array<string, Model>
     */
    public static function family(Model $model): array
    {
        $group = self::groupOf($model);
        if ($group === null) {
            return [self::localeOf($model) => $model];
        }

        $links = TranslationLink::query()
            ->where('translatable_type', $model->getMorphClass())
            ->where('group_uuid', $group)
            ->get();

        $ids = $links->pluck('translatable_id')->all();

        /** @var \Illuminate\Database\Eloquent\Collection<int, Model> $rows */
        $rows = $model->newQuery()->withoutGlobalScopes()->whereIn($model->getKeyName(), $ids)->get();
        $byId = $rows->keyBy($model->getKeyName());

        $out = [];
        foreach ($links as $link) {
            $row = $byId->get($link->translatable_id);
            if ($row !== null) {
                $out[$link->locale] = $row;
            }
        }

        return $out;
    }

    /**
     * خانواده‌ی ترجمه‌ی **چند** رکورد با تعداد کوئری ثابت — برای صفحه‌ی «وضعیت ترجمه‌ها».
     *
     * `family()` برای هر رکورد دو کوئری می‌زند؛ روی یک صفحه‌ی ۲۵تایی یعنی ۵۰ کوئری. این متد
     * همان نتیجه را با سه کوئری می‌دهد: پیوندهای همین رکوردها، پیوندهای هم‌گروهشان، و خودِ
     * رکوردهای مقصد.
     *
     * @param  \Illuminate\Support\Collection<int, Model>|array<int, Model>  $models  همه از یک نوع
     * @return array<int, array<string, Model>>  شناسه‌ی رکورد ⇒ [کد زبان ⇒ رکورد]
     */
    public static function familiesFor($models): array
    {
        $models = $models instanceof \Illuminate\Support\Collection ? $models : collect($models);
        if ($models->isEmpty()) {
            return [];
        }

        /** @var Model $sample */
        $sample = $models->first();
        $type = $sample->getMorphClass();
        $defaultLocale = Locales::defaultCode();

        $ownLinks = TranslationLink::query()
            ->where('translatable_type', $type)
            ->whereIn('translatable_id', $models->map(fn (Model $m) => $m->getKey())->all())
            ->get()
            ->keyBy('translatable_id');

        $groups = $ownLinks->pluck('group_uuid')->unique()->values()->all();

        $siblings = $groups === [] ? collect() : TranslationLink::query()
            ->where('translatable_type', $type)
            ->whereIn('group_uuid', $groups)
            ->get();

        $rows = $siblings->isEmpty() ? collect() : $sample->newQuery()->withoutGlobalScopes()
            ->whereIn($sample->getKeyName(), $siblings->pluck('translatable_id')->unique()->all())
            ->get()->keyBy($sample->getKeyName());

        $byGroup = [];
        foreach ($siblings as $link) {
            $row = $rows->get($link->translatable_id);
            if ($row !== null) {
                $byGroup[$link->group_uuid][$link->locale] = $row;
            }
        }

        $out = [];
        foreach ($models as $model) {
            $link = $ownLinks->get($model->getKey());
            $out[$model->getKey()] = $link !== null
                ? ($byGroup[$link->group_uuid] ?? [$link->locale => $model])
                : [$defaultLocale => $model];   // بدون پیوند = زبان پیش‌فرض، بدون ترجمه
        }

        return $out;
    }

    /**
     * نسخه‌ی یک محتوا در زبان دلخواه (null اگر ترجمه نشده).
     *
     * @param  Model  $model
     * @param  string  $locale
     * @return Model|null
     */
    public static function translation(Model $model, string $locale): ?Model
    {
        if (self::localeOf($model) === $locale) {
            return $model;
        }

        return self::family($model)[$locale] ?? null;
    }

    /**
     * آدرس عمومی نسخه‌ی یک محتوا در هر زبان فعال — برای تگ‌های hreflang و سوییچر زبان.
     *
     * فقط زبان‌هایی برمی‌گردند که واقعاً نسخه‌ی منتشرشده‌ای دارند (قانون honest gap:
     * hreflang جعلی به صفحه‌ی ناموجود، در سرچ کنسول خطا می‌دهد).
     *
     * @param  Model  $model
     * @return array<string, array{language: Language, url: string}>
     */
    public static function alternates(Model $model): array
    {
        $family = self::family($model);
        $out = [];

        foreach (Locales::all() as $language) {
            $row = $family[$language->code] ?? null;
            if ($row === null) {
                continue;
            }
            $url = Translatable::urlOf($row, $language);
            if ($url === null) {
                continue;
            }
            $out[$language->code] = ['language' => $language, 'url' => $url];
        }

        return $out;
    }

    /**
     * خالی‌کردن حافظه‌ی درخواست‌محور (تست‌ها).
     *
     * @return void
     */
    public static function flushMemo(): void
    {
        self::$memo = [];
    }
}
