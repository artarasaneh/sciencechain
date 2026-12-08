<?php

namespace Modules\Academy\Import\Rocket;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyFiles;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Import\ShopMoney;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\CourseSection;
use Modules\Academy\Models\LegacyMap;
use Modules\Shop\Models\Product;
use Modules\Shop\Support\Currency;
use RuntimeException;

/**
 * کاتالوگ Rocket LMS ⇐ ماژول آموزش — ۲۰۲۶-۱۲-۰۷.
 *
 * دسته (`categories`)، مدرس (`users` صاحب دوره ⇐ «عضو تیم» هسته)، دوره (`webinars`)، فصل
 * (`webinar_chapters`) و جلسه (`files`). دوره‌ی پولی یک محصول فروشگاه می‌گیرد که قیمتش آنجاست.
 *
 * قاعده‌ها:
 * - نامک عیناً همان مبدأ است (با حروف بزرگ و فارسی)، چون آدرس بدون ریدایرکت می‌ماند.
 * - اجرای دوباره همان ردیف را به‌روز می‌کند (`legacy_id` و `academy_legacy_map`)؛ ردیف
 *   هم‌نامکی که دستی ساخته شده و هنوز به مبدأ وصل نیست «پذیرفته» می‌شود، نه تکرار.
 * - مبلغ مبدأ ریال است و به واحد فروشگاه (`Currency::code()`) تبدیل می‌شود.
 * - جلسه‌ای که فایل ندارد (`#`) یا آدرسش صفحه است نه فایل، پیش‌نویس وارد می‌شود تا شاگرد
 *   جلسه‌ی خراب نبیند؛ شمارش در گزارش است.
 */
final class CatalogImporter
{
    /** نام مبدأ در `academy_legacy_map` */
    public const SOURCE = 'rocketlms';

    /** پسوندهایی که «فایل جلسه» حساب می‌شوند */
    private const FILE_EXTENSIONS = [
        'mp4', 'm4v', 'webm', 'mov', 'mkv', 'wmv', 'avi', 'flv', 'mp3', 'm4a', 'wav', 'ogg',
        'pdf', 'zip', 'rar', '7z', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx',
    ];

    /** پسوندهای ویدیو */
    private const VIDEO_EXTENSIONS = ['mp4', 'm4v', 'webm', 'mov', 'mkv', 'wmv', 'avi', 'flv'];

    /** ویدیوهایی که مرورگر بدون تبدیل پخش نمی‌کند */
    private const UNPLAYABLE = ['wmv', 'avi', 'flv'];

    /**
     * @param  string  $source  اتصال دیتابیس مبدأ
     * @param  ImportReport  $report
     * @param  LegacyFiles  $files
     */
    public function __construct(
        private readonly string $source,
        private readonly ImportReport $report,
        private readonly LegacyFiles $files,
    ) {}

    /**
     * کل کاتالوگ به ترتیب وابستگی، در یک تراکنش (یا همه یا هیچ).
     *
     * @return void
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = $this->categories();
            $instructors = $this->instructors();
            $courses = $this->courses($categories, $instructors);
            $sections = $this->sections($courses);
            $this->lessons($courses, $sections);
        });
    }

    /**
     * دسته‌های دوره؛ والد در دور دوم، وقتی همه ساخته شده‌اند.
     *
     * @return array<int, int> شناسه‌ی مبدأ ⇐ شناسه‌ی مقصد
     */
    private function categories(): array
    {
        $titles = RocketTranslations::load($this->source, 'category_translations', 'category_id');
        $rows = DB::connection($this->source)->table('categories')->orderBy('id')->get();
        $map = [];

        foreach ($rows as $row) {
            $category = $this->adopt(CourseCategory::class, (int) $row->id, (string) $row->slug, 'دسته‌ی دوره');
            if ($category === null) {
                continue;
            }

            $created = ! $category->exists;
            $category->fill([
                'name'         => RocketTranslations::title($titles[(int) $row->id] ?? null, (string) $row->slug),
                'slug'         => (string) $row->slug,
                'order_column' => (int) ($row->order ?? 0),
                'legacy_id'    => (int) $row->id,
            ]);
            if ($created) {
                $category->is_active = true;
            }

            $image = $this->files->import($row->icon ?? null, $this->report, 'تصویر دسته‌ی دوره');
            if ($image !== null) {
                $category->image = $image;
            }

            $category->save();
            $map[(int) $row->id] = (int) $category->id;
            $this->report->add('دسته‌ی دوره', $created ? 'ساخته شد' : 'به‌روز شد');
        }

        foreach ($rows as $row) {
            if (! isset($map[(int) $row->id])) {
                continue;
            }

            $parent = $row->parent_id ? ($map[(int) $row->parent_id] ?? null) : null;
            CourseCategory::query()->whereKey($map[(int) $row->id])->update(['parent_id' => $parent]);
        }

        return $map;
    }

    /**
     * مدرس هر دوره ⇐ «عضو تیم» هسته (صفحه‌ی عمومی مدرس). حساب کاربری مدرس جداگانه در
     * بخش کاربران وارد می‌شود؛ پیوندشان ایمیل است (`team_members.user_email`).
     *
     * @return array<int, int> شناسه‌ی کاربر مبدأ ⇐ شناسه‌ی عضو تیم
     */
    private function instructors(): array
    {
        $ids = DB::connection($this->source)->table('webinars')->distinct()->pluck('teacher_id')
            ->map(fn ($id): int => (int) $id)->filter()->values()->all();

        $map = [];
        foreach (DB::connection($this->source)->table('users')->whereIn('id', $ids)->orderBy('id')->get() as $row) {
            $localId = LegacyMap::localId(self::SOURCE, 'instructor', (int) $row->id);
            $member = $localId !== null ? TeamMember::query()->find($localId) : null;
            $created = $member === null;
            $member ??= new TeamMember(['status' => 'published', 'sort_order' => 0]);

            $name = trim((string) ($row->full_name ?? ''));
            $name = $name !== '' ? $name : 'مدرس ' . $row->id;

            $member->fill([
                'name'        => $name,
                'position'    => self::clean($row->headline ?? null),
                'short_bio'   => self::clean($row->bio ?? null),
                'description' => self::clean($row->about ?? null),
                'user_email'  => self::clean(mb_strtolower((string) ($row->email ?? ''))),
            ]);
            if ($created) {
                $member->slug = $this->teamSlug($name, (int) $row->id);
            }

            $photo = $this->files->import($row->avatar ?? null, $this->report, 'تصویر مدرس');
            if ($photo !== null) {
                $member->photo = $photo;
            }

            $member->save();
            LegacyMap::remember(self::SOURCE, 'instructor', (int) $row->id, (int) $member->id);
            $map[(int) $row->id] = (int) $member->id;
            $this->report->add('مدرس (عضو تیم)', $created ? 'ساخته شد' : 'به‌روز شد');

            if (! empty($row->deleted_at)) {
                $this->report->add('مدرس (عضو تیم)', 'حسابش در مبدأ حذف‌شده بود');
            }
        }

        return $map;
    }

    /**
     * دوره‌ها و محصول فروشگاه دوره‌های پولی.
     *
     * @param  array<int, int>  $categories
     * @param  array<int, int>  $instructors
     * @return array<int, int> شناسه‌ی مبدأ ⇐ شناسه‌ی مقصد
     */
    private function courses(array $categories, array $instructors): array
    {
        $texts = RocketTranslations::load($this->source, 'webinar_translations', 'webinar_id');
        $map = [];

        foreach (DB::connection($this->source)->table('webinars')->orderBy('id')->get() as $row) {
            if (! empty($row->deleted_at)) {
                $this->report->add('دوره', 'حذف‌شده در مبدأ (وارد نشد)');

                continue;
            }

            $course = $this->adopt(Course::class, (int) $row->id, (string) $row->slug, 'دوره');
            if ($course === null) {
                continue;
            }

            $text = $texts[(int) $row->id] ?? null;
            $created = ! $course->exists;
            $price = (float) ($row->price ?? 0);

            $course->fill([
                'category_id'      => $row->category_id ? ($categories[(int) $row->category_id] ?? null) : null,
                'instructor_id'    => $instructors[(int) $row->teacher_id] ?? null,
                'title'            => RocketTranslations::title($text, (string) $row->slug),
                'slug'             => (string) $row->slug,
                // Rocket خلاصه ندارد؛ توضیح سئوی دوره کوتاه‌ترین متن معرف آن است
                'excerpt'          => self::clean($text->seo_description ?? null),
                'body'             => self::clean($text->description ?? null),
                'intro_video'      => $this->introVideo($row),
                'duration_minutes' => $row->duration ? (int) $row->duration : null,
                'is_free'          => $price <= 0,
                'access_days'      => $row->access_days ? (int) $row->access_days : null,
                'status'           => self::courseStatus((string) $row->status),
                'published_at'     => LegacyTime::fromUnix($row->created_at ?? null),
                'legacy_id'        => (int) $row->id,
            ]);

            $cover = $this->files->import(($row->thumbnail ?? null) ?: ($row->image_cover ?? null), $this->report, 'تصویر دوره');
            if ($cover !== null) {
                $course->cover = $cover;
            }

            $course->save();
            $this->syncProduct($course, $price);

            $map[(int) $row->id] = (int) $course->id;
            $this->report->add('دوره', $created ? 'ساخته شد' : 'به‌روز شد');
            $this->report->add('دوره', $price > 0 ? 'پولی' : 'رایگان');
        }

        return $map;
    }

    /**
     * محصول فروشگاهِ دوره‌ی پولی: قیمت فقط آنجاست (README ماژول، «قیمت و خرید»).
     *
     * دوره‌ای که در مبدأ رایگان شده محصول قبلی‌اش را نگه می‌دارد ولی `is_free` می‌گیرد؛ پاک‌کردن
     * محصول (و سفارش‌های متصل) تصمیم مدیر است، نه واردکننده.
     *
     * @param  Course  $course
     * @param  float  $rials  قیمت مبدأ به ریال
     * @return void
     */
    private function syncProduct(Course $course, float $rials): void
    {
        if ($rials <= 0) {
            return;
        }

        if (! class_exists(Product::class) || ! Schema::hasTable('products')) {
            $this->report->add('محصول دوره', 'فروشگاه نصب نیست (قیمت وارد نشد)');

            return;
        }

        $product = $course->product_id ? Product::query()->find($course->product_id) : null;
        $created = $product === null;
        $product ??= new Product();

        $product->fill([
            'title'        => $course->title,
            'price'        => self::shopAmount($rials),
            'status'       => 'published',
            'manage_stock' => false,
            'stock_status' => 'in_stock',
        ]);
        if ($created) {
            // نامک جدا از نامک دوره تا با محصول یا نوشته‌ی هم‌نام برخورد نکند (HasGlobalPermalink)
            $product->slug = 'course-' . $course->slug;
            $product->published_at = $course->published_at ?? now();
        }
        $product->save();

        if ((int) $course->product_id !== (int) $product->id) {
            $course->product_id = (int) $product->id;
            $course->save();
        }

        $this->report->add('محصول دوره', $created ? 'ساخته شد' : 'به‌روز شد');
    }

    /**
     * فصل‌ها. ترتیب: `order` مبدأ و بعد شناسه (۱۹ دوره همه‌ی فصل‌ها را بی‌ترتیب دارند).
     *
     * @param  array<int, int>  $courses
     * @return array<int, int>
     */
    private function sections(array $courses): array
    {
        $titles = RocketTranslations::load($this->source, 'webinar_chapter_translations', 'webinar_chapter_id');
        $map = [];

        foreach (DB::connection($this->source)->table('webinar_chapters')->orderBy('id')->get() as $row) {
            $courseId = $courses[(int) $row->webinar_id] ?? null;
            if ($courseId === null) {
                $this->report->add('فصل', 'دوره‌اش وارد نشده (رد شد)');

                continue;
            }

            $section = CourseSection::query()->firstOrNew(['legacy_id' => (int) $row->id]);
            $created = ! $section->exists;
            $section->fill([
                'course_id'    => $courseId,
                'title'        => RocketTranslations::title($titles[(int) $row->id] ?? null, 'فصل ' . $row->id),
                'sort'         => (int) ($row->order ?? 0),
                'is_published' => ($row->status ?? 'active') === 'active',
            ])->save();

            $map[(int) $row->id] = (int) $section->id;
            $this->report->add('فصل', $created ? 'ساخته شد' : 'به‌روز شد');
        }

        return $map;
    }

    /**
     * جلسه‌ها. ترتیب از `webinar_chapter_items` (در دامپ `files.order` همه خالی است).
     *
     * @param  array<int, int>  $courses
     * @param  array<int, int>  $sections
     * @return void
     */
    private function lessons(array $courses, array $sections): void
    {
        $texts = RocketTranslations::load($this->source, 'file_translations', 'file_id');
        $order = DB::connection($this->source)->table('webinar_chapter_items')->where('type', 'file')
            ->pluck('order', 'item_id')->all();

        foreach (DB::connection($this->source)->table('files')->orderBy('id')->get() as $row) {
            if (! empty($row->deleted_at)) {
                $this->report->add('جلسه', 'حذف‌شده در مبدأ (وارد نشد)');

                continue;
            }

            $courseId = $courses[(int) $row->webinar_id] ?? null;
            if ($courseId === null) {
                $this->report->add('جلسه', 'دوره‌اش وارد نشده (رد شد)');

                continue;
            }

            $url = self::url((string) ($row->file ?? ''));
            $extension = $url !== null ? self::extension($url) : '';
            $isFile = in_array($extension, self::FILE_EXTENSIONS, true);
            $isVideo = in_array($extension, self::VIDEO_EXTENSIONS, true)
                || ($extension === '' && ($row->file_type ?? '') === 'video');
            $active = ($row->status ?? 'active') === 'active';
            $text = $texts[(int) $row->id] ?? null;

            $lesson = CourseLesson::query()->firstOrNew(['legacy_id' => (int) $row->id]);
            $created = ! $lesson->exists;
            $lesson->fill([
                'course_id'  => $courseId,
                'section_id' => $row->chapter_id ? ($sections[(int) $row->chapter_id] ?? null) : null,
                'title'      => RocketTranslations::title($text, 'جلسه ' . $row->id),
                'type'       => $isVideo ? CourseLesson::TYPE_VIDEO : CourseLesson::TYPE_FILE,
                'body'       => self::clean($text->description ?? null),
                'media'      => $url !== null ? ['provider' => 'external', 'url' => $url] : null,
                'is_preview' => ($row->accessibility ?? 'paid') === 'free',
                'sort'       => (int) ($order[(int) $row->id] ?? $row->order ?? 0),
                'status'     => $active && $isFile ? CourseLesson::STATUS_PUBLISHED : CourseLesson::STATUS_DRAFT,
            ])->save();

            $this->report->add('جلسه', $created ? 'ساخته شد' : 'به‌روز شد');
            $this->countLessonIssues($url, $extension, $isFile, $active);
        }
    }

    /**
     * شمارش‌هایی که مدیر پیش از تعویض باید ببیند (بدون آدرس کامل؛ فقط دامنه).
     *
     * @param  string|null  $url
     * @param  string  $extension
     * @param  bool  $isFile
     * @param  bool  $active
     * @return void
     */
    private function countLessonIssues(?string $url, string $extension, bool $isFile, bool $active): void
    {
        $section = 'جلسه‌ی پیش‌نویس';

        if ($url === null) {
            $this->report->add($section, 'بدون فایل');
        } elseif (! $isFile) {
            $this->report->add($section, 'آدرس صفحه است نه فایل');
        } elseif (! $active) {
            $this->report->add($section, 'غیرفعال در مبدأ');
        }

        if ($url === null) {
            return;
        }

        $this->report->add('میزبان فایل جلسه', (string) parse_url($url, PHP_URL_HOST));

        if (in_array($extension, self::UNPLAYABLE, true)) {
            $this->report->add('هشدار جلسه', "فرمت {$extension} (مرورگر پخش نمی‌کند)");
        }
        if (str_starts_with($url, 'http://')) {
            $this->report->add('هشدار جلسه', 'آدرس http (روی سایت https مسدود می‌شود)');
        }
    }

    /**
     * ویدیوی معرفی دوره.
     *
     * @param  object  $row
     * @return array{provider: string, url: string}|null
     */
    private function introVideo(object $row): ?array
    {
        $value = trim((string) ($row->video_demo ?? ''));
        if ($value === '') {
            return null;
        }

        if (LegacyFiles::storePath($value) !== null) {
            $local = $this->files->import($value, $this->report, 'ویدیوی معرفی');

            return $local !== null ? ['provider' => 'local', 'url' => '/storage/' . $local] : null;
        }

        $url = self::url($value);
        if ($url === null) {
            $this->report->add('ویدیوی معرفی', 'آدرس نامعتبر (وارد نشد)');

            return null;
        }

        $provider = match ($row->video_demo_source ?? null) {
            'youtube' => 'youtube',
            'vimeo'   => 'vimeo',
            default   => 'external',
        };

        return ['provider' => $provider, 'url' => $url];
    }

    /**
     * ردیف مقصد برای ردیف مبدأ: با `legacy_id`؛ یا ردیف هم‌نامکی که هنوز به مبدأ وصل نشده
     * (پذیرفته می‌شود)؛ وگرنه مدل نو. null یعنی نامک را ردیف دیگری از مبدأ گرفته است.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  int  $legacyId
     * @param  string  $slug
     * @param  string  $section
     * @return TModel|null
     */
    private function adopt(string $model, int $legacyId, string $slug, string $section): ?Model
    {
        $found = $model::query()->where('legacy_id', $legacyId)->first();
        if ($found !== null) {
            return $found;
        }

        $bySlug = $model::query()->where('slug', $slug)->first();
        if ($bySlug === null) {
            return new $model();
        }

        if ($bySlug->legacy_id === null) {
            $this->report->add($section, 'ردیف دستی هم‌نامک پذیرفته شد');

            return $bySlug;
        }

        $this->report->add($section, 'نامک تکراری (رد شد)');

        return null;
    }

    /**
     * نامک آزاد عضو تیم؛ نام فارسی همان‌طور فارسی می‌ماند (رفتار فرم پنل).
     *
     * @param  string  $name
     * @param  int  $legacyId
     * @return string
     */
    private function teamSlug(string $name, int $legacyId): string
    {
        $base = Str::slug($name, '-', null);
        $base = $base !== '' ? $base : 'instructor-' . $legacyId;
        $slug = $base;

        for ($i = 2; TeamMember::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /**
     * مبلغ ریالی مبدأ به واحد فروشگاه.
     *
     * @param  float  $rials
     * @return int
     *
     * @throws RuntimeException
     */
    public static function shopAmount(float $rials): int
    {
        return ShopMoney::convert($rials, Currency::RIAL);
    }

    /**
     * وضعیت دوره‌ی Rocket ⇐ ماژول آموزش.
     *
     * @param  string  $status
     * @return string
     */
    private static function courseStatus(string $status): string
    {
        return match ($status) {
            'active'   => Course::STATUS_PUBLISHED,
            'inactive' => Course::STATUS_ARCHIVED,
            default    => Course::STATUS_DRAFT,
        };
    }

    /**
     * آدرس http(s) معتبر، با حروف غیر ASCII کدشده؛ null برای `#`، خالی یا نامعتبر.
     *
     * @param  string  $value
     * @return string|null
     */
    public static function url(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || preg_match('#^https?://#i', $value) !== 1) {
            return null;
        }

        $encoded = (string) preg_replace_callback('/[^\x21-\x7e]/u', fn (array $m): string => rawurlencode($m[0]), $value);
        $host = (string) parse_url($encoded, PHP_URL_HOST);

        if (filter_var($encoded, FILTER_VALIDATE_URL) === false || ! str_contains($host, '.')) {
            return null;
        }

        return $encoded;
    }

    /**
     * پسوند فایل از مسیر آدرس (کوچک)، یا رشته‌ی خالی.
     *
     * @param  string  $url
     * @return string
     */
    private static function extension(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return str_ends_with($path, '/') ? '' : strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    /**
     * متن تمیز یا null.
     *
     * @param  mixed  $value
     * @return string|null
     */
    private static function clean(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
