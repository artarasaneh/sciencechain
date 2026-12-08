<?php

namespace Modules\Academy\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\LessonProgress;
use Modules\Academy\Services\EnrollmentService;
use Modules\Academy\Services\ProgressService;
use Modules\Academy\Support\CourseOutline;
use Modules\Academy\Support\CourseSeo;
use Modules\Academy\Support\LessonMediaUrl;

/**
 * پخش جلسه‌ها: صفحه‌ی جلسه با لینک امضاشده‌ی فایل، علامت «تکمیل شد» و ذخیره‌ی جای پخش.
 */
class LearnController extends Controller
{
    /** پسوندهایی که مرورگر خودش پخش می‌کند؛ بقیه (مثل wmv داده‌ی قدیمی) لینک دانلود می‌گیرند. */
    private const PLAYABLE = ['mp4', 'm4v', 'webm', 'ogv', 'ogg', 'mov'];

    /**
     * @param  EnrollmentService  $enrollments
     * @param  ProgressService  $progress
     * @param  LessonMediaUrl  $media
     */
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly ProgressService $progress,
        private readonly LessonMediaUrl $media,
    ) {}

    /**
     * صفحه‌ی یک جلسه. بدون شماره‌ی جلسه: ادامه از آخرین جلسه‌ی دیده‌شده، وگرنه اولین جلسه‌ی دیدنی.
     *
     * @param  Request  $request
     * @param  string  $slug
     * @param  int|null  $lesson
     * @return View|RedirectResponse
     */
    public function show(Request $request, string $slug, ?int $lesson = null): View|RedirectResponse
    {
        $course = CourseController::findPublished($slug);
        if ($course->slug !== $slug) {
            return redirect()->route('academy.learn', array_filter([$course->slug, $lesson]), 301);
        }

        $user = $request->user();
        $outline = new CourseOutline($course);
        $enrollment = $this->enrollments->activeEnrollment($user, $course);

        if ($lesson === null) {
            $start = $this->startLesson($outline, $enrollment);
            if ($start === null) {
                return redirect()->route('academy.course', $course->slug)
                    ->with('error', $enrollment ? 'این دوره هنوز جلسه‌ای برای دیدن ندارد.' : 'برای شروع این دوره باید در آن ثبت‌نام کنید.');
            }

            return redirect()->route('academy.learn', [$course->slug, $start->id]);
        }

        $current = $outline->find($lesson);
        abort_if($current === null, 404);

        if (! $this->enrollments->canViewLesson($user, $current)) {
            if ($user === null) {
                return redirect()->guest(route('login'));
            }

            return redirect()->route('academy.course', $course->slug)->with('error', 'برای دیدن این جلسه باید در دوره ثبت‌نام کنید.');
        }

        $raw = $current->storedMediaUrl();
        $completed = $enrollment
            ? LessonProgress::query()->where('user_id', $user->getKey())->where('course_id', $course->id)
                ->whereNotNull('completed_at')->pluck('lesson_id')->map(fn ($id) => (int) $id)->all()
            : [];
        $position = $enrollment
            ? (int) LessonProgress::query()->where('user_id', $user->getKey())->where('lesson_id', $current->id)->value('position_seconds')
            : 0;

        CourseSeo::private($current->title . ' | ' . $course->title);

        return view('academy::front.learn', [
            'course'     => $course,
            'outline'    => $outline,
            'lesson'     => $current,
            'enrollment' => $enrollment,
            'mediaUrl'   => $this->media->for($current, $user),
            'playable'   => $current->type === CourseLesson::TYPE_VIDEO && $raw !== null && self::playable($raw),
            'completed'  => $completed,
            'position'   => $position,
            'previous'   => $outline->sibling($current, -1),
            'next'       => $outline->sibling($current, 1),
        ]);
    }

    /**
     * علامت «تکمیل شد» و رفتن به جلسه‌ی بعد.
     *
     * @param  Request  $request
     * @param  string  $slug
     * @param  int  $lesson
     * @return RedirectResponse
     */
    public function complete(Request $request, string $slug, int $lesson): RedirectResponse
    {
        [$course, $outline, $current] = $this->enrolledLesson($request, $slug, $lesson);

        $this->progress->markComplete($request->user(), $current);
        $percent = (int) CourseEnrollment::query()->where('user_id', $request->user()->getKey())
            ->where('course_id', $course->id)->value('progress_percent');

        $next = $outline->sibling($current, 1);
        if ($next !== null) {
            return redirect()->route('academy.learn', [$course->slug, $next->id]);
        }

        return redirect()->route('academy.learn', [$course->slug, $current->id])
            ->with('success', $percent >= 100 ? 'همه‌ی جلسه‌های این دوره را تمام کردید.' : 'این جلسه تمام شد.');
    }

    /**
     * ذخیره‌ی جای پخش ویدیو (از اسکریپت صفحه‌ی جلسه).
     *
     * @param  Request  $request
     * @param  string  $slug
     * @param  int  $lesson
     * @return JsonResponse
     */
    public function position(Request $request, string $slug, int $lesson): JsonResponse
    {
        $data = $request->validate(['seconds' => ['required', 'integer', 'min:0', 'max:86400']]);
        [, , $current] = $this->enrolledLesson($request, $slug, $lesson);

        $this->progress->savePosition($request->user(), $current, (int) $data['seconds']);

        return response()->json(['ok' => true]);
    }

    /**
     * دوره، سرفصل و جلسه برای کاربری که ثبت‌نام فعال دارد؛ وگرنه ۴۰۳ (جلسه‌ی ناموجود ۴۰۴).
     *
     * @param  Request  $request
     * @param  string  $slug
     * @param  int  $lesson
     * @return array{0: Course, 1: CourseOutline, 2: CourseLesson}
     */
    private function enrolledLesson(Request $request, string $slug, int $lesson): array
    {
        $course = CourseController::findPublished($slug);
        $outline = new CourseOutline($course);
        $current = $outline->find($lesson);
        abort_if($current === null, 404);
        abort_unless($this->enrollments->hasAccess($request->user(), $course), 403);

        return [$course, $outline, $current];
    }

    /**
     * جلسه‌ی شروع: آخرین جلسه‌ای که دانشجو دیده، وگرنه اولین جلسه؛ مهمان یا کاربر بدون ثبت‌نام فقط
     * اولین جلسه‌ی پیش‌نمایش.
     *
     * @param  CourseOutline  $outline
     * @param  CourseEnrollment|null  $enrollment
     * @return CourseLesson|null
     */
    private function startLesson(CourseOutline $outline, ?CourseEnrollment $enrollment): ?CourseLesson
    {
        if ($enrollment === null) {
            return $outline->lessons()->first(fn (CourseLesson $l) => $l->is_preview);
        }

        return ($enrollment->last_lesson_id ? $outline->find((int) $enrollment->last_lesson_id) : null)
            ?? $outline->lessons()->first();
    }

    /**
     * آیا مرورگر این آدرس را خودش پخش می‌کند؟ (از روی پسوند مسیر)
     *
     * @param  string  $url
     * @return bool
     */
    private static function playable(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::PLAYABLE, true);
    }
}
