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
use Modules\Academy\Services\AcademyCheckout;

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

        CourseSeo::course($course, $course->is_free ? 0 : $course->price, $crumbs);

        $comments = AcademySettings::commentsEnabled()
            ? $course->comments()->where('status', 'approved')->latest('id')
                ->simplePaginate(10, ['*'], 'academy_comments_page')->fragment('academy-comments')
            : null;

        return view('academy::front.course', [
            'academyComments' => $comments,
            'course'     => $course,
            'outline'    => $outline,
            'enrollment' => $enrollment,
            'checkoutAvailable' => AcademyCheckout::configured(),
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

    /** ورود به پرداخت مستقل دوره برای دانشجوی واردشده. */
    public function buy(Request $request, string $slug, AcademyCheckout $checkout): RedirectResponse
    {
        $course = self::findPublished($slug);
        if ($this->enrollments->hasAccess($request->user(), $course)) {
            return redirect()->route('academy.learn', $course->slug);
        }

        $order = $checkout->begin($request->user(), $course);

        return redirect()->route('academy.orders.show', $order);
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
}
