<?php

namespace Modules\Academy\Support;

use App\Models\Setting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;

/**
 * پرس‌وجوی فهرست دوره‌ها با پارامترهای نشانی، هم‌خوان با فهرست Rocket LMS تا آدرس‌های ایندکس‌شده‌ی
 * قدیمی (`/classes?free=on`، `?sort=newest&page=2`) همان نتیجه را بدهند:
 *
 * - `free=on`: فقط دوره‌های رایگان.
 * - `discount=on`: فقط دوره‌هایی که محصول فروشگاهشان تخفیف دارد (`compare_price` بزرگ‌تر از قیمت).
 * - `sort`: `newest` (پیش‌فرض)، `bestsellers` (بیشترین ثبت‌نام فعال)، `expensive`، `inexpensive`.
 *   مقدار دیگر (مثل `best_rates` در Rocket، که این‌جا امتیازی برایش نیست) ⇒ ترتیب پیش‌فرض.
 * - `search`: جستجو در عنوان.
 * - `page`: صفحه.
 */
final class CourseCatalog
{
    /** @var list<string> */
    public const SORTS = ['newest', 'bestsellers', 'expensive', 'inexpensive'];

    /**
     * پارامترهایی که مجموعه‌ی نتیجه را عوض می‌کنند و در canonical می‌مانند. `sort` فقط ترتیب همان
     * مجموعه است، پس canonical آن به نسخه‌ی بی‌ترتیب می‌رود.
     *
     * @var list<string>
     */
    public const CONTENT_PARAMS = ['free', 'discount', 'search'];

    public const KEY_PER_PAGE = 'academy_catalog_per_page';

    public const DEFAULT_PER_PAGE = 12;

    /**
     * دوره‌های منتشرشده، صفحه‌بندی‌شده، با فیلترهای همین درخواست.
     *
     * @param  Request  $request
     * @param  CourseCategory|null  $category  دسته (با زیردسته‌های مستقیمش)، یا null برای همه
     * @return LengthAwarePaginator
     */
    public function paginate(Request $request, ?CourseCategory $category = null): LengthAwarePaginator
    {
        $query = Course::query()->published()
            ->with(['category', 'instructor'])
            ->withCount(['lessons as published_lessons_count' => fn (Builder $q) => $q->where('status', CourseLesson::STATUS_PUBLISHED)]);

        if (self::shopReady()) {
            $query->with('product');
        }

        if ($category !== null) {
            $ids = $category->children()->pluck('id')->push($category->id)->all();
            $query->whereIn('category_id', $ids);
        }

        if (self::flag($request, 'free')) {
            $query->where('is_free', true);
        }

        if (self::flag($request, 'discount')) {
            if (self::shopReady()) {
                $query->where('is_free', false)->whereHas('product', fn (Builder $q) => $q->onSale());
            } else {
                // بدون فروشگاه هیچ قیمتی، پس هیچ تخفیفی نیست
                $query->whereRaw('1 = 0');
            }
        }

        $search = self::search($request);
        if ($search !== '') {
            $query->where('title', 'like', '%' . addcslashes($search, '%_\\') . '%');
        }

        $this->applySort($query, self::sort($request));

        return $query->paginate(self::perPage())->withQueryString();
    }

    /**
     * ترتیب فعلی (یکی از SORTS)، یا `newest` برای مقدار نامعتبر/خالی.
     *
     * @param  Request  $request
     * @return string
     */
    public static function sort(Request $request): string
    {
        $sort = $request->query('sort');

        return is_string($sort) && in_array($sort, self::SORTS, true) ? $sort : 'newest';
    }

    /**
     * عبارت جستجو (تمیز و کوتاه‌شده).
     *
     * @param  Request  $request
     * @return string
     */
    public static function search(Request $request): string
    {
        $value = $request->query('search');

        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    /**
     * آیا یک فیلتر چک‌باکسی روشن است؟ (Rocket مقدار `on` می‌فرستاد؛ `1` هم پذیرفته می‌شود)
     *
     * @param  Request  $request
     * @param  string  $key
     * @return bool
     */
    public static function flag(Request $request, string $key): bool
    {
        return in_array($request->query($key), ['on', '1'], true);
    }

    /**
     * تعداد دوره در هر صفحه (تنظیم `academy_catalog_per_page`، بین ۱ و ۶۰).
     *
     * @return int
     */
    public static function perPage(): int
    {
        $value = (int) Setting::get(self::KEY_PER_PAGE, self::DEFAULT_PER_PAGE);

        return $value >= 1 && $value <= 60 ? $value : self::DEFAULT_PER_PAGE;
    }

    /**
     * آیا قیمت دوره‌ها از فروشگاه خواندنی است؟
     *
     * @return bool
     */
    public static function shopReady(): bool
    {
        return class_exists(\Modules\Shop\Models\Product::class) && module_active('shop');
    }

    /**
     * اعمال ترتیب. «جدیدترین» بر اساس زمان انتشار، و اگر خالی است زمان ساخت.
     *
     * @param  Builder<Course>  $query
     * @param  string  $sort
     * @return void
     */
    private function applySort(Builder $query, string $sort): void
    {
        if ($sort === 'bestsellers') {
            $query->withCount(['enrollments as active_students_count' => fn (Builder $q) => $q->whereNull('revoked_at')])
                ->orderByDesc('active_students_count');
        } elseif (in_array($sort, ['expensive', 'inexpensive'], true) && self::shopReady()) {
            // دوره‌ی رایگان قیمتی ندارد (null): در «گران‌ترین» آخر و در «ارزان‌ترین» اول می‌آید
            $price = \Modules\Shop\Models\Product::query()->select('price')->whereColumn('products.id', 'courses.product_id');
            $query->orderBy($price, $sort === 'expensive' ? 'desc' : 'asc');
        }

        $query->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id');
    }

    /**
     * شمار ثبت‌نام‌های فعال یک دوره (برای «دانشجو»ی صفحه‌ی دوره).
     *
     * @param  Course  $course
     * @return int
     */
    public static function studentsCount(Course $course): int
    {
        return CourseEnrollment::query()->where('course_id', $course->id)->active()->count();
    }
}
