<?php

namespace Modules\Academy\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use App\Support\PageCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\CourseSection;
use Modules\Academy\Support\CourseMedia;
use Modules\Academy\Support\EditorHtml;
use Modules\Academy\Support\InstructorAccess;

class CourseEditorController extends Controller
{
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

    public function storeForInstructor(Request $request): RedirectResponse
    {
        $instructor = InstructorAccess::memberId($request->user());
        abort_if($instructor === null, 404);

        return $this->saved(Course::query()->create($this->courseData($request, instructor: $instructor)));
    }

    /** اطلاعات دوره‌ی موجود و وضعیت انتشار آن. */
    public function update(Request $request, Course $course): RedirectResponse
    {
        $course->update($this->courseData($request, $course));

        return $this->saved($course);
    }

    /** اطلاعات محتوایی دورهٔ خود مدرس. */
    public function updateContent(Request $request, Course $course): RedirectResponse
    {
        InstructorAccess::authorize($request->user(), $course);
        $data = $request->validateWithBag('course', $this->contentRules());
        $course->update($this->contentData($data, $course));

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
    private function courseData(Request $request, ?Course $course = null, ?int $instructor = null): array
    {
        $slug = Rule::unique('courses', 'slug');
        if ($course !== null) {
            $slug->ignore($course);
        }

        $seoRules = $instructor === null && module_active('seo') ? [
            'meta_title' => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'seo' => ['sometimes', 'array'],
            'seo.focus_keyword' => ['nullable', 'string', 'max:191'],
            'seo.canonical' => ['nullable', 'string', 'max:500'],
            'seo.robots_noindex' => ['nullable', 'boolean'],
            'seo.robots_nofollow' => ['nullable', 'boolean'],
            'seo.og_title' => ['nullable', 'string', 'max:191'],
            'seo.og_description' => ['nullable', 'string', 'max:300'],
            'seo.og_image' => ['nullable', 'string', 'max:255'],
            'seo.faq_title' => ['nullable', 'string', 'max:191'],
            'seo.faq_heading' => ['nullable', 'in:h2,h3,h4,h5,h6'],
            'seo.faq' => ['nullable', 'array', 'max:20'],
            'seo.faq.*.q' => ['nullable', 'string', 'max:300'],
            'seo.faq.*.a' => ['nullable', 'string', 'max:3000'],
        ] : [];
        $data = $request->validateWithBag('course', [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:191', 'regex:/\A[\p{L}\p{M}\p{N}_-]+\z/u', $slug],
            ...$seoRules,
            ...$this->contentRules(),
            'access_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
            'is_free' => ['required', 'boolean'],
            'price' => ['nullable', 'required_if:is_free,0', 'integer', 'min:1', 'max:1000000000000'],
            'compare_price' => ['nullable', 'integer', 'gt:price', 'max:1000000000000'],
            ...($instructor === null ? [
                'status' => ['required', Rule::in([Course::STATUS_DRAFT, Course::STATUS_PUBLISHED, Course::STATUS_ARCHIVED])],
                'instructor_id' => ['nullable', 'integer', Rule::exists('team_members', 'id')],
            ] : []),
            'category_id' => ['nullable', 'integer', Rule::exists('course_categories', 'id')],
        ]);

        unset($data['seo']);
        if ($instructor !== null) {
            $data['instructor_id'] = $instructor;
            $data['status'] = Course::STATUS_DRAFT;
        }
        foreach (['meta_title', 'meta_description'] as $name) {
            if (isset($data[$name])) {
                $data[$name] = trim(strip_tags($data[$name])) ?: null;
            }
        }

        if ($data['is_free']) {
            $data['price'] = null;
            $data['compare_price'] = null;
        }

        if ($data['status'] === Course::STATUS_PUBLISHED && $course?->published_at === null) {
            $data['published_at'] = now();
        }

        return $this->contentData($data, $course);
    }

    private function contentRules(): array
    {
        $selection = [
            'bail', 'nullable', 'string', 'max:255', 'regex:~\Auploads/(?!.*\.\.)[a-zA-Z0-9_/.-]+\.(?:jpe?g|png|gif|webp)\z~i',
            function (string $attribute, string $value, \Closure $fail): void {
                if (! Storage::disk('public')->exists($value)) {
                    $fail('تصویر انتخاب‌شده در کتابخانهٔ رسانه پیدا نشد.');
                }
            },
        ];

        return [
            'excerpt' => ['nullable', 'string', 'max:15000'],
            'body' => ['nullable', 'string', 'max:500000'],
            'featured_image_selection' => $selection,
            'cover_selection' => $selection,
            'featured_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'],
            'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'],
            ...CourseMedia::rules('intro'),
        ];
    }

    private function contentData(array $data, ?Course $course): array
    {
        foreach (['excerpt', 'body'] as $name) {
            if (array_key_exists($name, $data)) {
                $data[$name] = EditorHtml::clean($data[$name]);
            }
        }

        foreach (['featured_image', 'cover'] as $name) {
            $selectionField = $name.'_selection';
            if (isset($data[$selectionField])) {
                $data[$name] = $data[$selectionField];
            }
            unset($data[$selectionField]);

            $field = $name.'_file';
            if (isset($data[$field])) {
                $path = $data[$field]->store('academy/course-images', 'public');
                if ($path === false) {
                    throw ValidationException::withMessages([$field => 'ذخیرهٔ تصویر انجام نشد. دوباره تلاش کنید.'])->errorBag('course');
                }
                $data[$name] = $path;
            }
        }

        $data['intro_video'] = CourseMedia::selection($data, 'intro', $course?->intro_video, 'course');

        return array_diff_key($data, array_flip(['featured_image_file', 'cover_file', 'intro_source', 'intro_file', 'intro_url']));
    }

    /** @return array<string, mixed> */
    private function sectionData(Request $request, string $bag): array
    {
        $data = $request->validateWithBag($bag, [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:500000'],
            'sort' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'is_published' => ['required', 'boolean'],
        ]);
        if (array_key_exists('body', $data)) {
            $data['body'] = EditorHtml::clean($data['body']);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function lessonData(Request $request, Course $course, CourseLesson $lesson, string $bag): array
    {
        $data = $request->validateWithBag($bag, [
            'title' => ['required', 'string', 'max:255'],
            'section_id' => ['nullable', 'integer', Rule::exists('course_sections', 'id')->where('course_id', $course->id)],
            'type' => ['required', Rule::in([CourseLesson::TYPE_VIDEO, CourseLesson::TYPE_TEXT, CourseLesson::TYPE_FILE])],
            ...CourseMedia::rules('media', lesson: true),
            'body' => ['nullable', 'string', 'max:500000'],
            'sort' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'is_preview' => ['required', 'boolean'],
            'status' => ['required', Rule::in([CourseLesson::STATUS_DRAFT, CourseLesson::STATUS_PUBLISHED])],
        ]);

        if (array_key_exists('body', $data)) {
            $data['body'] = EditorHtml::clean($data['body']);
            $data['body_is_html'] = true;
        }

        // Older form submissions only carry media_url and may explicitly clear it.
        if (! isset($data['media_source']) && array_key_exists('media_url', $data)) {
            $data['media_source'] = $data['media_url'] === null ? 'none' : 'external';
        }
        $data['media'] = CourseMedia::selection($data, 'media', $lesson->media, $bag);
        unset($data['media_source'], $data['media_url'], $data['media_file']);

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
