<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\AdminListLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    /** قالب‌های مجاز برای صفحات */
    private const TEMPLATES = ['default', 'full-width', 'sidebar', 'landing'];

    /**
     * لیست صفحات با امکان مرتب‌سازی
     */
    public function index(Request $request): View
    {
        $allowedSorts = ['title', 'status', 'order_column', 'created_at'];
        $sortBy  = in_array($request->get('sort_by'), $allowedSorts, true)
            ? $request->get('sort_by')
            : 'order_column';
        $sortDir = $request->get('sort_dir') === 'desc' ? 'desc' : 'asc';

        // سایت چندزبانه: هر برگه یک ردیف (زبان انتخاب‌شده‌ی فهرست)، نسخه‌های دیگرش در
        // ستون‌های زبان — بدون ماژول چندزبانگی همان کوئری قبلی
        $pages = AdminListLanguage::run(Page::class, fn () => Page::orderBy($sortBy, $sortDir)
            ->paginate(20)
            ->withQueryString());

        return view('admin.pages.index', compact('pages'));
    }

    /**
     * فرم ایجاد صفحه جدید
     */
    public function create(): View
    {
        $templates = self::TEMPLATES;

        return view('admin.pages.create', compact('templates'));
    }

    /**
     * ذخیره صفحه جدید
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());
        $data['content'] = $data['content'] ?? ''; // ستون content در DB اجازه null نمی‌دهد

        $page = Page::create($data);

        return redirect()
            ->route('admin.pages.edit', $page)
            ->with('success', 'صفحه با موفقیت ایجاد شد.');
    }

    /**
     * نمایش جزئیات صفحه — redirect به ویرایش
     */
    public function show(Page $page): RedirectResponse
    {
        return redirect()->route('admin.pages.edit', $page);
    }

    /**
     * فرم ویرایش صفحه
     */
    public function edit(Page $page): View
    {
        $templates = self::TEMPLATES;

        return view('admin.pages.edit', compact('page', 'templates'));
    }

    /**
     * به‌روزرسانی صفحه
     */
    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate($this->rules($page->id), $this->messages());
        $data['content'] = $data['content'] ?? ''; // ستون content در DB اجازه null نمی‌دهد

        $page->update($data);

        return redirect()
            ->route('admin.pages.edit', $page)
            ->with('success', 'صفحه با موفقیت به‌روزرسانی شد.');
    }

    /**
     * کپی برگه (۲۰۲۶-۱۱-۱۹): عیناً همان برگه — طراحی آرت‌منتور (config)، محتوا، تصویر، قالب/نوع، تنظیمات دیدگاه،
     * متای سئو و بخش‌های سازنده‌ی قدیمی — به‌صورت **پیش‌نویس** با عنوان «… (کپی)» و نامک یکتای تازه، تا بعداً ویرایش شود.
     * پیش‌نویس ⇒ تا مدیر منتشرش نکند نه روی سایت است نه در نقشه‌ی سایت (محتوای تکراری برای گوگل ساخته نمی‌شود).
     * داده‌ی ماژول‌ها (مثل seo_meta) با رخداد PageDuplicated کپی می‌شود.
     *
     * @param  Page  $page
     * @return RedirectResponse
     */
    public function duplicate(Page $page): RedirectResponse
    {
        $copy = \Illuminate\Support\Facades\DB::transaction(function () use ($page) {
            $copy = $page->replicate(['created_at', 'updated_at', 'deleted_at']);
            $copy->title = $page->title . ' (کپی)';
            // HasGlobalPermalink ⇒ اگر «-copy» هم گرفته شده باشد، پسوند عددی می‌گیرد
            $copy->slug = $page->slug . '-copy';
            $copy->status = 'draft';
            $copy->save();

            // سازنده‌ی قدیمی (page_sections ⇒ page_elements)؛ برگه‌های آرت‌منتوری همه‌چیز را در config دارند
            foreach ($page->sections()->with('elements')->get() as $section) {
                $newSection = $copy->sections()->save($section->replicate(['page_id', 'created_at', 'updated_at']));
                foreach ($section->elements as $element) {
                    $newSection->elements()->save($element->replicate(['section_id', 'created_at', 'updated_at']));
                }
            }

            event(new \App\Events\PageDuplicated($page, $copy));

            return $copy;
        });

        return redirect()
            ->route('admin.pages.edit', $copy)
            ->with('success', 'کپی برگه ساخته شد (پیش‌نویس). عنوان و نامک را بررسی و بعد منتشر کنید.');
    }

    /**
     * حذف (soft delete) صفحه
     */
    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()
            ->route('admin.pages.index')
            ->with('success', 'صفحه با موفقیت حذف شد.');
    }

    /**
     * قوانین اعتبارسنجی مشترک
     *
     * @return array<string, mixed>
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'title'            => ['required', 'string', 'max:255'],
            'slug'             => ['nullable', 'string', 'max:255',
                Rule::unique('pages', 'slug')->ignore($ignoreId)->whereNull('deleted_at'),
            ],
            'content'          => ['nullable', 'string'],
            'template'         => ['nullable', 'string', 'in:' . implode(',', self::TEMPLATES)],
            'status'           => ['required', 'in:draft,published'],
            'meta_title'       => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'order_column'     => ['nullable', 'integer', 'min:0'],
            // مسیر نسبی دیسک public از انتخابگر رسانه (مثل posts/x.jpg یا uploads/...) — بدون «..»/آدرس خارجی
            'featured_image'   => ['nullable', 'string', 'max:255', 'regex:/^(?!.*\.\.)[A-Za-z0-9_\-\/\.]+\.(jpe?g|png|gif|webp)$/i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'title.required'       => 'عنوان صفحه الزامی است.',
            'title.max'            => 'عنوان نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            'content.required'     => 'محتوای صفحه الزامی است.',
            'status.required'      => 'وضعیت صفحه الزامی است.',
            'status.in'            => 'وضعیت انتخاب‌شده معتبر نیست.',
            'slug.unique'          => 'این slug قبلاً استفاده شده است.',
            'template.in'          => 'قالب انتخاب‌شده معتبر نیست.',
            'meta_title.max'       => 'عنوان SEO نباید بیشتر از ۶۰ کاراکتر باشد.',
            'meta_description.max' => 'توضیحات SEO نباید بیشتر از ۱۶۰ کاراکتر باشد.',
            'featured_image.regex' => 'تصویر شاخص باید از رسانه انتخاب شود.',
        ];
    }
}
