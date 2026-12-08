<?php

namespace Modules\Academy\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\LessonProgress;
use Modules\Academy\Services\EnrollmentService;
use Modules\Academy\Support\AcademySettings;
use Modules\Academy\Support\CourseCatalog;
use Modules\Academy\Support\CourseOutline;
use Modules\Academy\Support\CourseSeo;
use RuntimeException;

/**
 * صفحه‌ی دوره، ثبت‌نام رایگان و افزودن دوره‌ی پولی به سبد فروشگاه.
 */
class CourseController extends Controller
{
    /**
     * @param  EnrollmentService  $enrollments
     * @param  AcademySettings  $settings
     */
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly AcademySettings $settings,
    ) {}

    /**
     * صفحه‌ی دوره.
     *
     * @param  Request  $request
     * @param  string  $slug
     * @return View|RedirectResponse
     */
    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $course = self::findPublished($slug);
        if ($course->slug !== $slug) {
            return redirect()->route('academy.course', $course->slug, 301);
        }

        $course->load(['category.parent', 'instructor']);
        $outline = new CourseOutline($course);
        $user = $request->user();
        $enrollment = $this->enrollments->activeEnrollment($user, $course);
        $product = self::product($course);

        $completed = $user && $enrollment
            ? LessonProgress::query()->where('user_id', $user->getKey())->where('course_id', $course->id)
                ->whereNotNull('completed_at')->pluck('lesson_id')->all()
            : [];

        $catalogTitle = $this->settings->catalogTitle();
        $crumbs = array_values(array_filter([
            ['خانه', url('/')],
            [$catalogTitle, route('academy.catalog')],
            $course->category ? [(string) $course->category->name, route('academy.category', $course->category->slug)] : null,
            [(string) $course->title, null],
        ]));

        CourseSeo::course($course, $course->is_free ? 0 : ($product ? (int) $product->price : null), $crumbs);

        return view('academy::front.course', [
            'course'     => $course,
            'outline'    => $outline,
            'enrollment' => $enrollment,
            'product'    => $product,
            'inCart'     => $product !== null && self::inCart((int) $product->id),
            'completed'  => array_map('intval', $completed),
            'students'   => CourseCatalog::studentsCount($course),
            'crumbs'     => $crumbs,
        ]);
    }

    /**
     * ثبت‌نام یک‌کلیکی در دوره‌ی رایگان.
     *
     * @param  Request  $request
     * @param  string  $slug
     * @return RedirectResponse
     */
    public function enroll(Request $request, string $slug): RedirectResponse
    {
        $course = self::findPublished($slug);

        try {
            $this->enrollments->enrollFree($request->user(), $course);
        } catch (DomainException $e) {
            return redirect()->route('academy.course', $course->slug)->with('error', $e->getMessage());
        }

        return redirect()->route('academy.learn', $course->slug)->with('success', 'ثبت‌نام شدید؛ یادگیری را از همین‌جا شروع کنید.');
    }

    /**
     * افزودن دوره‌ی پولی به سبد فروشگاه و رفتن به سبد. دوره‌ای که در سبد هست دوباره اضافه نمی‌شود
     * (تعداد یک دوره همیشه یک است).
     *
     * @param  Request  $request
     * @param  string  $slug
     * @return RedirectResponse
     */
    public function buy(Request $request, string $slug): RedirectResponse
    {
        $course = self::findPublished($slug);
        $back = redirect()->route('academy.course', $course->slug);

        if ($this->enrollments->hasAccess($request->user(), $course)) {
            return redirect()->route('academy.learn', $course->slug)->with('success', 'شما در این دوره ثبت‌نام کرده‌اید.');
        }

        $product = self::product($course);
        if ($course->is_free || $product === null || ! \Illuminate\Support\Facades\Route::has('shop.cart.index')) {
            return $back->with('error', 'این دوره الان از راه سبد خرید فروخته نمی‌شود.');
        }

        if (! self::inCart((int) $product->id)) {
            try {
                app(\Modules\Shop\Services\CartService::class)->add((int) $product->id, 1);
            } catch (RuntimeException $e) {
                return $back->with('error', $e->getMessage());
            }
        }

        return redirect()->route('shop.cart.index')->with('success', 'دوره به سبد خرید اضافه شد.');
    }

    /**
     * دوره‌ی منتشرشده با این نامک، یا ۴۰۴. اگر نامک فقط در بزرگی/کوچکی حروف فرق دارد هم پیدا می‌شود
     * (MySQL با collation بی‌حساسیت خودش چنین است، SQLite نه) تا کنترلر به نامک رسمی ۳۰۱ بدهد.
     *
     * @param  string  $slug
     * @return Course
     */
    public static function findPublished(string $slug): Course
    {
        return Course::query()->published()->where('slug', $slug)->first()
            ?? Course::query()->published()->whereRaw('LOWER(slug) = ?', [mb_strtolower($slug)])->firstOrFail();
    }

    /**
     * محصول فروشگاهِ دوره‌ی پولی، اگر فروشگاه فعال است. وضعیت انتشار خودِ محصول عمداً سنجیده نمی‌شود:
     * محصول فقط نگه‌دارنده‌ی قیمت است و انتشار دوره تعیین می‌کند فروخته شود یا نه.
     *
     * @param  Course  $course
     * @return \Modules\Shop\Models\Product|null
     */
    private static function product(Course $course): ?object
    {
        if ($course->is_free || $course->product_id === null || ! CourseCatalog::shopReady()) {
            return null;
        }

        return $course->product;
    }

    /**
     * آیا این محصول همین حالا در سبد کاربر یا مهمان است؟
     *
     * @param  int  $productId
     * @return bool
     */
    private static function inCart(int $productId): bool
    {
        if (! class_exists(\Modules\Shop\Services\CartService::class)) {
            return false;
        }

        return app(\Modules\Shop\Services\CartService::class)->getCart()->items()->where('product_id', $productId)->exists();
    }
}
