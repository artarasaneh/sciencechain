<?php

namespace Modules\Academy\Import\Rocket;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyFiles;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Models\LegacyMap;

/**
 * وبلاگ Rocket LMS ⇐ نوشته‌ها و دسته‌های هسته — ۲۰۲۶-۱۲-۰۷.
 *
 * - نامک عیناً همان مبدأ است (حروف بزرگ و فارسی)، چون آدرس نوشته بدون ریدایرکت می‌ماند. اگر هسته
 *   نامک را عوض کند (`HasGlobalPermalink`: برخورد با برگه، محصول یا مسیر رزرو)، هر دو نامک در
 *   یادداشت گزارش می‌آیند تا برایش ریدایرکت ساخته شود.
 * - متن از ترجمه‌ی `fa`، بعد `en`، بعد هر زبان دیگر (`RocketTranslations`). خلاصه بی‌HTML است و
 *   توضیح متا حداکثر ۲۵۵ نویسه (اندازه‌ی ستون هسته).
 * - تصویر شاخص فقط از `/store/` (`LegacyFiles`)؛ آدرس کامل، از جمله تصویر نمونه‌ی مشترک، وارد
 *   نمی‌شود. تصویر `/store/` داخل متن هم کپی و آدرسش ریشه‌نسبی (`/storage/legacy/...`) می‌شود.
 * - نویسنده همان حساب واردشده‌ی Rocket است؛ اگر وارد نشده، اولین مدیر ارشد سایت.
 * - ذکر منبع (`--source-credits`): نوشته‌ای که برگردان مقاله‌ی دیگری است یک بند «منبع» با پیوند به
 *   مقاله‌ی اصلی ته متن می‌گیرد، با کلاس `ar-source-credit` تا بعد از بازنویسی پیدا و برداشته شود.
 * - اجرای دوباره کار سایت تازه را پاک نمی‌کند: اثر انگشت چیزی که واردکننده نوشته در
 *   `academy_legacy_map` می‌ماند، و نوشته یا دسته‌ای که بعد از ورود دستی ویرایش یا حذف شده، یا از
 *   قبل با همان نامک در سایت بوده، دست نمی‌خورد. شمار بازدید و تاریخ ساخت فقط بار اول نوشته می‌شوند.
 */
final class BlogImporter
{
    /** نوع نگاشت نوشته */
    public const ENTITY = 'post';

    /** نوع نگاشت دسته‌ی نوشته */
    public const CATEGORY_ENTITY = 'blog_category';

    /** کلاس بند ذکر منبع */
    public const CREDIT_CLASS = 'ar-source-credit';

    /** اثر انگشت ردیفی که از قبل در سایت بود و فقط به مبدأ وصل شد؛ هرگز بازنویسی نمی‌شود */
    private const ADOPTED = 'adopted';

    /** اندازه‌ی هر دسته (متن نوشته‌ها بلند است) */
    private const BATCH = 50;

    /** طول ستون‌های رشته‌ای هسته */
    private const STRING_LENGTH = 255;

    /** ستون‌هایی از نوشته که واردکننده می‌نویسد و ویرایش دستی‌شان سنجیده می‌شود */
    private const POST_FIELDS = [
        'user_id', 'category_id', 'title', 'slug', 'excerpt', 'content', 'featured_image', 'status',
        'is_commentable', 'meta_description', 'published_at',
    ];

    /** ستون‌هایی از دسته که واردکننده می‌نویسد */
    private const CATEGORY_FIELDS = ['name', 'slug', 'description'];

    /** @var array<int, int> شناسه‌ی کاربر Rocket ⇐ کاربر سایت */
    private array $users = [];

    /** @var array<int, int|null> شناسه‌ی دسته‌ی Rocket ⇐ دسته‌ی سایت */
    private array $categories = [];

    /** @var array<string, true> نامک‌های فایل ذکر منبع که در مبدأ پیدا شدند */
    private array $usedCredits = [];

    /** مدیر ارشدی که نوشته‌ی بی‌نویسنده به او می‌رسد (یک بار خوانده می‌شود) */
    private int|false|null $fallbackAuthor = false;

    /**
     * @param  string  $source  اتصال دیتابیس مبدأ
     * @param  ImportReport  $report
     * @param  LegacyFiles  $files
     * @param  array<string, array{url: string, title: string}>  $credits  نامک کوچک ⇐ مقاله‌ی اصلی
     */
    public function __construct(
        private readonly string $source,
        private readonly ImportReport $report,
        private readonly LegacyFiles $files,
        private readonly array $credits = [],
    ) {}

    /**
     * دسته‌ها در یک تراکنش، بعد نوشته‌ها دسته‌به‌دسته.
     *
     * @return void
     */
    public function run(): void
    {
        foreach (LegacyMap::allFor(CatalogImporter::SOURCE, UserImporter::ENTITY) as $rocketId => $map) {
            $this->users[$rocketId] = $map['local_id'];
        }

        DB::transaction(fn () => $this->categories());

        $mapped = LegacyMap::allFor(CatalogImporter::SOURCE, self::ENTITY);
        DB::connection($this->source)->table('blog')->orderBy('id')->chunkById(self::BATCH, function (Collection $rows) use ($mapped): void {
            $ids = $rows->map(fn (object $row): int => (int) $row->id)->all();
            $texts = RocketTranslations::load($this->source, 'blog_translations', 'blog_id', $ids);

            DB::transaction(function () use ($rows, $texts, $mapped): void {
                foreach ($rows as $row) {
                    $this->post($row, $texts[(int) $row->id] ?? null, $mapped[(int) $row->id] ?? null);
                }
            });
        });

        foreach (array_keys(array_diff_key($this->credits, $this->usedCredits)) as $slug) {
            $this->report->add('ذکر منبع', 'نامک در مبدأ نبود');
            $this->report->note("ذکر منبع: نوشته‌ای با نامک «{$slug}» در مبدأ نیست.");
        }
    }

    /**
     * بند ذکر منبع که ته متن نوشته می‌آید.
     *
     * @param  array{url: string, title: string}  $credit
     * @return string
     */
    public static function creditHtml(array $credit): string
    {
        $label = $credit['title'] !== '' ? $credit['title'] : (string) parse_url($credit['url'], PHP_URL_HOST);

        return '<p class="' . self::CREDIT_CLASS . '">منبع: <a href="' . e($credit['url']) . '" target="_blank" rel="noopener">'
            . e($label) . '</a></p>';
    }

    /**
     * دسته‌های وبلاگ.
     *
     * @return void
     */
    private function categories(): void
    {
        $names = RocketTranslations::load($this->source, 'blog_category_translations', 'blog_category_id');
        $mapped = LegacyMap::allFor(CatalogImporter::SOURCE, self::CATEGORY_ENTITY);

        foreach (DB::connection($this->source)->table('blog_categories')->orderBy('id')->get() as $row) {
            $id = (int) $row->id;
            $slug = trim((string) $row->slug);
            if ($slug === '') {
                $this->report->add('دسته‌ی نوشته', 'بی‌نامک (وارد نشد)');

                continue;
            }

            [$localId] = $this->write(Category::class, 'دسته‌ی نوشته', self::CATEGORY_ENTITY, $id, $mapped[$id] ?? null, [
                'name'        => mb_substr(RocketTranslations::title($names[$id] ?? null, $slug), 0, self::STRING_LENGTH),
                'slug'        => $slug,
                'description' => self::plain($row->description ?? null),
            ], self::CATEGORY_FIELDS);
            $this->categories[$id] = $localId;
        }
    }

    /**
     * یک نوشته.
     *
     * @param  object  $row
     * @param  object|null  $text  بهترین ردیف ترجمه
     * @param  array{local_id: int, fingerprint: string|null}|null  $map
     * @return void
     */
    private function post(object $row, ?object $text, ?array $map): void
    {
        $slug = trim((string) $row->slug);
        $author = $this->author((int) ($row->author_id ?? 0));
        if ($slug === '' || $author === null) {
            $this->report->add('نوشته', $slug === '' ? 'بی‌نامک (وارد نشد)' : 'بی‌نویسنده و بی‌مدیر ارشد (وارد نشد)');

            return;
        }

        $key = mb_strtolower($slug);
        $credit = $this->credits[$key] ?? null;
        if ($credit !== null) {
            $this->usedCredits[$key] = true;
        }

        $meta = self::plain($text->meta_description ?? null);
        if ($meta !== null && mb_strlen($meta) > self::STRING_LENGTH) {
            $this->report->add('نوشته', 'توضیح متای بلند کوتاه شد');
            $meta = self::shorten($meta, self::STRING_LENGTH);
        }
        $publishedAt = LegacyTime::fromUnix($row->created_at ?? null);

        [, $outcome] = $this->write(Post::class, 'نوشته', self::ENTITY, (int) $row->id, $map, [
            'user_id'          => $author,
            'category_id'      => $this->categories[(int) ($row->category_id ?? 0)] ?? null,
            'title'            => mb_substr(RocketTranslations::title($text, $slug), 0, self::STRING_LENGTH),
            'slug'             => $slug,
            'excerpt'          => self::plain($text->description ?? null),
            'content'          => $this->content((string) ($text->content ?? ''), $credit),
            'featured_image'   => $this->files->import($row->image ?? null, $this->report, 'تصویر نوشته'),
            'status'           => ($row->status ?? '') === 'publish' ? 'published' : 'draft',
            'is_commentable'   => (bool) ($row->enable_comment ?? true),
            'meta_description' => $meta,
            'published_at'     => $publishedAt,
        ], self::POST_FIELDS, [
            'view_count' => max(0, (int) ($row->visit_count ?? 0)),
            'created_at' => $publishedAt ?? now(),
            'updated_at' => LegacyTime::fromUnix($row->updated_at ?? null) ?? $publishedAt ?? now(),
        ]);

        if ($credit !== null) {
            $this->report->add('ذکر منبع', in_array($outcome, ['created', 'updated', 'unchanged'], true)
                ? 'در متن نوشته هست'
                : 'نوشته دست نخورد (منبع اضافه نشد)');
        }
    }

    /**
     * نوشتن یک ردیف مقصد با قاعده‌ی «کار سایت تازه دست نمی‌خورد».
     *
     * @param  class-string<Model>  $model
     * @param  string  $section
     * @param  string  $entity
     * @param  int  $legacyId
     * @param  array{local_id: int, fingerprint: string|null}|null  $map
     * @param  array<string, mixed>  $values
     * @param  list<string>  $fields
     * @param  array<string, mixed>  $createOnly  فقط برای ردیف تازه
     * @return array{0: int|null, 1: string}  شناسه‌ی مقصد (null یعنی ردیفی برای وصل‌شدن نیست) و نتیجه
     */
    private function write(string $model, string $section, string $entity, int $legacyId, ?array $map, array $values, array $fields, array $createOnly = []): array
    {
        $record = $map !== null ? $model::withTrashed()->find($map['local_id']) : null;
        if ($map !== null && ($record === null || $record->trashed())) {
            $this->report->add($section, 'در سایت تازه حذف شده (برنگشت)');

            return [null, 'deleted'];
        }

        if ($record === null) {
            $existing = $model::withTrashed()->where('slug', $values['slug'])->first();
            if ($existing !== null) {
                return $this->adoptExisting($existing, $section, $entity, $legacyId);
            }
        }

        if ($record !== null) {
            $current = self::state($record, $fields);
            if ($map['fingerprint'] === self::ADOPTED || ($map['fingerprint'] !== null && $map['fingerprint'] !== $current)) {
                $this->report->add($section, $map['fingerprint'] === self::ADOPTED ? 'از قبل در سایت بود (دست نخورد)' : 'در سایت تازه ویرایش شده (دست نخورد)');

                return [(int) $record->getKey(), 'kept'];
            }

            $record->fill($values);
            if (self::state($record, $fields) === $current) {
                LegacyMap::remember(CatalogImporter::SOURCE, $entity, $legacyId, (int) $record->getKey(), $current);
                $this->report->add($section, 'بدون تغییر');

                return [(int) $record->getKey(), 'unchanged'];
            }
        } else {
            $record = new $model();
            $record->forceFill($createOnly);
            $record->fill($values);
        }

        $created = ! $record->exists;
        $record->save();

        if ($record->getAttribute('slug') !== $values['slug']) {
            $this->report->add($section, 'نامک را هسته عوض کرد (ریدایرکت لازم)');
            $this->report->note("{$section}: نامک «{$values['slug']}» در سایت «{$record->getAttribute('slug')}» شد.");
        }

        LegacyMap::remember(CatalogImporter::SOURCE, $entity, $legacyId, (int) $record->getKey(), self::state($record->fresh(), $fields));
        $this->report->add($section, $created ? 'ساخته شد' : 'به‌روز شد');

        return [(int) $record->getKey(), $created ? 'created' : 'updated'];
    }

    /**
     * ردیفی که با همان نامک از قبل در سایت است: وصل می‌شود ولی بازنویسی نه.
     *
     * @param  Model  $existing
     * @param  string  $section
     * @param  string  $entity
     * @param  int  $legacyId
     * @return array{0: int|null, 1: string}
     */
    private function adoptExisting(Model $existing, string $section, string $entity, int $legacyId): array
    {
        $taken = LegacyMap::query()->where('source', CatalogImporter::SOURCE)->where('entity', $entity)
            ->where('local_id', $existing->getKey())->where('legacy_id', '!=', $legacyId)->exists();
        if ($taken) {
            $this->report->add($section, 'نامک تکراری در مبدأ (وارد نشد)');

            return [null, 'conflict'];
        }

        LegacyMap::remember(CatalogImporter::SOURCE, $entity, $legacyId, (int) $existing->getKey(), self::ADOPTED);
        $this->report->add($section, 'از قبل در سایت بود (دست نخورد)');

        return [$existing->trashed() ? null : (int) $existing->getKey(), 'kept'];
    }

    /**
     * متن نوشته: تصویرهای `/store/` کپی و آدرسشان عوض می‌شود، و بند منبع ته متن می‌آید.
     *
     * @param  string  $html
     * @param  array{url: string, title: string}|null  $credit
     * @return string
     */
    private function content(string $html, ?array $credit): string
    {
        $html = (string) preg_replace_callback('/(\s(?:src|href)\s*=\s*)(["\'])([^"\']*)\2/i', function (array $match): string {
            $value = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (LegacyFiles::storePath($value) === null) {
                return $match[0];
            }

            $path = $this->files->import($value, $this->report, 'تصویر داخل نوشته');
            if ($path === null) {
                return $match[0];
            }

            $url = '/storage/' . implode('/', array_map('rawurlencode', explode('/', $path)));

            return $match[1] . $match[2] . $url . $match[2];
        }, $html);

        return $credit === null ? $html : rtrim($html) . "\n" . self::creditHtml($credit);
    }

    /**
     * نویسنده‌ی نوشته: حساب واردشده، وگرنه اولین مدیر ارشد سایت.
     *
     * @param  int  $rocketId
     * @return int|null
     */
    private function author(int $rocketId): ?int
    {
        if (isset($this->users[$rocketId])) {
            return $this->users[$rocketId];
        }

        if ($this->fallbackAuthor === false) {
            $id = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super-admin'))->orderBy('id')->value('id');
            $this->fallbackAuthor = $id === null ? null : (int) $id;
        }
        $this->report->add('نوشته', $this->fallbackAuthor === null ? 'نویسنده وارد نشده' : 'نویسنده وارد نشده (به مدیر ارشد رسید)');

        return $this->fallbackAuthor;
    }

    /**
     * اثر انگشت ستون‌هایی که واردکننده نوشته، با همان شکلی که از دیتابیس خوانده می‌شوند.
     *
     * @param  Model  $record
     * @param  list<string>  $fields
     * @return string
     */
    private static function state(Model $record, array $fields): string
    {
        $values = [];
        foreach ($fields as $field) {
            $value = $record->getAttribute($field);
            $values[$field] = match (true) {
                $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
                is_bool($value)                     => (int) $value,
                $value === null                     => null,
                default                             => (string) $value,
            };
        }

        return hash('sha256', (string) json_encode($values, JSON_UNESCAPED_UNICODE));
    }

    /**
     * متن ساده از HTML: مرز بندها فاصله می‌شود، موجودیت‌ها باز می‌شوند؛ null برای خالی.
     *
     * @param  mixed  $value
     * @return string|null
     */
    private static function plain(mixed $value): ?string
    {
        $text = (string) preg_replace('#<(?:br|/p|/div|/li|/h[1-6]|/tr)\b[^>]*>#i', ' ', (string) $value);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : $text;
    }

    /**
     * کوتاه‌کردن روی مرز کلمه، با «…».
     *
     * @param  string  $text
     * @param  int  $length
     * @return string
     */
    private static function shorten(string $text, int $length): string
    {
        $cut = mb_substr($text, 0, $length - 1);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space !== false && $space > intdiv($length, 2) ? mb_substr($cut, 0, $space) : $cut) . '…';
    }
}
