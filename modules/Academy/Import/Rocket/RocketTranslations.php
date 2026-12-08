<?php

namespace Modules\Academy\Import\Rocket;

use Illuminate\Support\Facades\DB;

/**
 * انتخاب ترجمه‌ی هر ردیف Rocket LMS — ۲۰۲۶-۱۲-۰۷.
 *
 * Rocket متن را در جدول‌های `*_translations` با ستون `locale` نگه می‌دارد. در دامپ ساینس‌چین
 * زبان سایت `FA` بود ولی بخش بزرگی از متن‌ها زیر `en` ذخیره شده‌اند و همان فارسی‌اند (۸۳ از ۱۰۴
 * فصل و ۳۷۳ از ۵۵۳ جلسه فقط ردیف `en` دارند)؛ چند ردیف هم با زبان بی‌معنی (`190`) آمده‌اند.
 * پس ترتیب همان رفتار خود Rocket است: `fa`، بعد `en` (زبان جایگزین لاراول)، بعد هر چه هست؛
 * ردیف بی‌عنوان همیشه آخر.
 */
final class RocketTranslations
{
    /** ترتیب ترجیح زبان */
    private const LOCALES = ['fa', 'en'];

    /**
     * بهترین ردیف ترجمه برای هر شناسه‌ی والد.
     *
     * @param  string  $connection
     * @param  string  $table  مثلاً `webinar_translations`
     * @param  string  $foreignKey  مثلاً `webinar_id`
     * @param  list<int>|null  $ids  فقط همین والدها (برای خواندن دسته‌به‌دسته‌ی متن‌های بلند)؛ null یعنی همه
     * @return array<int, object>
     */
    public static function load(string $connection, string $table, string $foreignKey, ?array $ids = null): array
    {
        $best = [];
        $query = DB::connection($connection)->table($table)->orderBy('id');
        if ($ids !== null) {
            $query->whereIn($foreignKey, $ids);
        }

        foreach ($query->get() as $row) {
            $id = (int) $row->{$foreignKey};
            $rank = self::rank($row);

            if (! isset($best[$id]) || $rank < $best[$id][0]) {
                $best[$id] = [$rank, $row];
            }
        }

        return array_map(fn (array $pair): object => $pair[1], $best);
    }

    /**
     * عنوان تمیزشده‌ی یک ردیف ترجمه، یا جایگزین.
     *
     * @param  object|null  $row
     * @param  string  $fallback
     * @return string
     */
    public static function title(?object $row, string $fallback): string
    {
        $title = trim((string) ($row->title ?? ''));

        return $title !== '' ? $title : $fallback;
    }

    /**
     * رتبه‌ی یک ردیف؛ کمتر بهتر.
     *
     * @param  object  $row
     * @return int
     */
    private static function rank(object $row): int
    {
        $index = array_search(strtolower(trim((string) ($row->locale ?? ''))), self::LOCALES, true);
        $rank = $index === false ? count(self::LOCALES) : $index;

        return trim((string) ($row->title ?? '')) === '' ? $rank + 10 : $rank;
    }
}
