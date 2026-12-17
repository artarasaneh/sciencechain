<?php

namespace Modules\Academy\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PageCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\CourseSection;
use Modules\Shop\Models\Product;

class CourseEditorController extends Controller
{
    /** فهرست همه‌ی دوره‌ها، از جمله دوره‌های رایگانِ بدون محصول. */
    public function index(): View
    {
        return view('academy::admin.index', [
            'courses' => Course::query()->orderBy('title')->orderBy('id')->paginate(30),
        ]);
    }

    /** دوره‌ی دارای محصول همیشه از همان صفحه‌ی محصول ویرایش می‌شود. */
    public function edit(Course $course): View|RedirectResponse
    {
        if ($course->product_id !== null && Route::has('admin.shop.products.edit') && $course->product()->exists()) {
            return $this->backToEditor($course);
        }

        return view('academy::admin.edit', compact('course'));
    }

    /** ساخت یک دوره برای محصول ذخیره‌شده، بدون دست زدن به قیمت محصول. */
    public function store(Request $request, int $product): RedirectResponse
    {
        abort_unless(module_active('shop') && class_exists(Product::class), 404);
        $product = Product::query()->findOrFail($product);

        $existing = Course::query()->where('product_id', $product->id)->first();
        if ($existing !== null) {
            return $this->backToEditor($existing);
        }

        $data = $this->courseData($request);
        $course = DB::transaction(function () use ($product, $data): Course {
            Product::query()->lockForUpdate()->findOrFail($product->id);

            return Course::query()->firstOrCreate(['product_id' => $product->id], $data);
        });

        return $this->saved($course);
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
        $section = $course->sections()->create($this->sectionData($request, 'section-new'));

        return $this->saved($course, 'section-'.$section->id);
    }

    /** به‌روزرسانی عنوان، ترتیب و وضعیت فصل همین دوره. */
    public function updateSection(Request $request, Course $course, int $section): RedirectResponse
    {
        $section = $course->sections()->findOrFail($section);
        $section->update($this->sectionData($request, 'section-'.$section->id));

        return $this->saved($course, 'section-'.$section->id);
    }

    /** افزودن جلسه با فصل اختیاری و پیش‌نویس یا انتشار. */
    public function storeLesson(Request $request, Course $course): RedirectResponse
    {
        $data = $this->lessonData($request, $course, new CourseLesson(), 'lesson-new');
        $lesson = $course->lessons()->create($data);

        return $this->saved($course, 'lesson-'.$lesson->id);
    }

    /** ویرایش جلسه با حفظ شناسه و پیشرفت دانشجوها. */
    public function updateLesson(Request $request, Course $course, int $lesson): RedirectResponse
    {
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
        ]);

        if ($course !== null && $course->product_id === null) {
            $data['is_free'] = $course->is_free;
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

    /** پس از ذخیره به همان محصول یا ویرایشگر دوره‌ی بدون محصول برگرد. */
    private function backToEditor(Course $course, string $anchor = 'academy-course'): RedirectResponse
    {
        $url = $course->product_id !== null && Route::has('admin.shop.products.edit') && $course->product()->exists()
            ? route('admin.shop.products.edit', $course->product_id)
            : route('admin.academy.courses.edit', $course);

        return redirect()->to($url.'#'.$anchor);
    }
}
