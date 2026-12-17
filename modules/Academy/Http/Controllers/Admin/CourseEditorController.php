<?php

namespace Modules\Academy\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use App\Support\PageCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\CourseSection;
use Modules\Academy\Support\InstructorAccess;

class CourseEditorController extends Controller
{
    /** فهرست همه‌ی دوره‌ها، از جمله دوره‌های رایگانِ بدون محصول. */
    public function index(): View
    {
        return view('academy::admin.index', [
            'courses' => Course::query()->orderBy('title')->orderBy('id')->paginate(30),
        ]);
    }

    /** فرم مستقل افزودن دوره. */
    public function create(): View
    {
        return $this->edit(new Course());
    }

    /** ویرایش دوره در خود آکادمی. */
    public function edit(Course $course): View
    {
        $instructors = ['' => 'بدون مدرس'] + TeamMember::query()->ordered()->pluck('name', 'id')->all();

        $categories = ['' => 'بدون دسته'] + \Modules\Academy\Models\CourseCategory::query()->orderBy('name')->pluck('name', 'id')->all();

        return view('academy::admin.edit', compact('course', 'instructors', 'categories'));
    }

    /** ساخت دوره با قیمت مستقل. */
    public function store(Request $request): RedirectResponse
    {
        return $this->saved(Course::query()->create($this->courseData($request)));
    }

    /** اطلاعات دوره‌ی موجود و وضعیت انتشار آن. */
    public function update(Request $request, Course $course): RedirectResponse
    {
        $course->update($this->courseData($request, $course));

        return $this->saved($course);
    }

    /** افزودن یک فصل به همین دوره. */
    public function storeSection(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeInstructor($request, $course);
        $section = $course->sections()->create($this->sectionData($request, 'section-new'));

        return $this->saved($course, 'section-'.$section->id);
    }

    /** به‌روزرسانی عنوان، ترتیب و وضعیت فصل همین دوره. */
    public function updateSection(Request $request, Course $course, int $section): RedirectResponse
    {
        $this->authorizeInstructor($request, $course);
        $section = $course->sections()->findOrFail($section);
        $section->update($this->sectionData($request, 'section-'.$section->id));

        return $this->saved($course, 'section-'.$section->id);
    }

    /** افزودن جلسه با فصل اختیاری و پیش‌نویس یا انتشار. */
    public function storeLesson(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeInstructor($request, $course);
        $data = $this->lessonData($request, $course, new CourseLesson(), 'lesson-new');
        $lesson = $course->lessons()->create($data);

        return $this->saved($course, 'lesson-'.$lesson->id);
    }

    /** ویرایش جلسه با حفظ شناسه و پیشرفت دانشجوها. */
    public function updateLesson(Request $request, Course $course, int $lesson): RedirectResponse
    {
        $this->authorizeInstructor($request, $course);
        $lesson = $course->lessons()->findOrFail($lesson);
        $lesson->update($this->lessonData($request, $course, $lesson, 'lesson-'.$lesson->id));

        return $this->saved($course, 'lesson-'.$lesson->id);
    }

    /** @return array<string, mixed> */
    private function courseData(Request $request, ?Course $course = null): array
    {
        $slug = Rule::unique('courses', 'slug');
        if ($course !== null) {
            $slug->ignore($course);
        }

        $data = $request->validateWithBag('course', [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:191', 'regex:/\A[\p{L}\p{M}\p{N}_-]+\z/u', $slug],
            'excerpt' => ['nullable', 'string', 'max:5000'],
            'body' => ['nullable', 'string'],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
            'status' => ['required', Rule::in([Course::STATUS_DRAFT, Course::STATUS_PUBLISHED, Course::STATUS_ARCHIVED])],
            'is_free' => ['required', 'boolean'],
            'price' => ['nullable', 'required_if:is_free,0', 'integer', 'min:1', 'max:1000000000000'],
            'compare_price' => ['nullable', 'integer', 'gt:price', 'max:1000000000000'],
            'instructor_id' => ['nullable', 'integer', Rule::exists('team_members', 'id')],
            'category_id' => ['nullable', 'integer', Rule::exists('course_categories', 'id')],
        ]);

        if ($data['is_free']) {
            $data['price'] = null;
            $data['compare_price'] = null;
        }

        if ($data['status'] === Course::STATUS_PUBLISHED && $course?->published_at === null) {
            $data['published_at'] = now();
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function sectionData(Request $request, string $bag): array
    {
        return $request->validateWithBag($bag, [
            'title' => ['required', 'string', 'max:255'],
            'sort' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'is_published' => ['required', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function lessonData(Request $request, Course $course, CourseLesson $lesson, string $bag): array
    {
        $data = $request->validateWithBag($bag, [
            'title' => ['required', 'string', 'max:255'],
            'section_id' => ['nullable', 'integer', Rule::exists('course_sections', 'id')->where('course_id', $course->id)],
            'type' => ['required', Rule::in([CourseLesson::TYPE_VIDEO, CourseLesson::TYPE_TEXT, CourseLesson::TYPE_FILE])],
            'media_url' => ['nullable', 'url:http,https', 'max:2048'],
            'body' => ['nullable', 'string'],
            'sort' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'is_preview' => ['required', 'boolean'],
            'status' => ['required', Rule::in([CourseLesson::STATUS_DRAFT, CourseLesson::STATUS_PUBLISHED])],
        ]);

        if ($request->routeIs('academy.instructor.*')) {
            $original = html_entity_decode(strip_tags(str_replace(['<br />', '<br>'], "\n", (string) $lesson->body)), ENT_QUOTES, 'UTF-8');
            $body = $data['body'] ?? '';
            if ($body === trim($original)) {
                unset($data['body']);
            } else {
                $data['body'] = $body === '' ? null : nl2br(e($body), false);
            }
        }

        $url = $data['media_url'] ?? null;
        unset($data['media_url']);
        if ($url !== $lesson->storedMediaUrl()) {
            $data['media'] = $url === null ? null : array_replace($lesson->media ?? [], [
                'provider' => 'external',
                'url' => $url,
            ]);
        }

        return $data;
    }

    /** تغییرات سرفصل و دوره باید به بازدیدکننده‌ی مهمان هم برسند. */
    private function saved(Course $course, string $anchor = 'academy-course'): RedirectResponse
    {
        PageCache::bump();

        return $this->backToEditor($course, $anchor)->with('academy_focus', $anchor)->with('success', 'تغییرات دوره ذخیره شد.');
    }

    /** کنترل مالکیت دوره در مسیرهای پنل استاد. */
    private function authorizeInstructor(Request $request, Course $course): void
    {
        if ($request->routeIs('academy.instructor.*')) {
            InstructorAccess::authorize($request->user(), $course);
        }
    }

    /** بازگشت به همان پنلی که تغییر را ثبت کرده است. */
    private function backToEditor(Course $course, string $anchor = 'academy-course'): RedirectResponse
    {
        $prefix = request()->routeIs('academy.instructor.*') ? 'academy.instructor.' : 'admin.academy.';

        return redirect()->to(route($prefix.'courses.edit', $course).'#'.$anchor);
    }
}
