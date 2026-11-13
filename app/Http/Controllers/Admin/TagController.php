<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagController extends Controller
{
    /**
     * لیست تگ‌ها با تعداد پست هر کدام
     */
    public function index(Request $request): View
    {
        $allowedSorts = ['name', 'created_at', 'posts_count'];
        $sortBy  = in_array($request->get('sort_by'), $allowedSorts, true)
            ? $request->get('sort_by')
            : 'name';
        $sortDir = $request->get('sort_dir') === 'desc' ? 'desc' : 'asc';

        $tags = Tag::withCount('posts')
            ->orderBy($sortBy, $sortDir)
            ->paginate(20)
            ->withQueryString();

        return view('admin.tags.index', compact('tags'));
    }

    /**
     * فرم ایجاد تگ جدید
     */
    public function create(): View
    {
        return view('admin.tags.create');
    }

    /**
     * ذخیره تگ جدید
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        Tag::create($data);

        return redirect()
            ->route('admin.tags.index')
            ->with('success', 'تگ با موفقیت ایجاد شد.');
    }

    /**
     * فرم ویرایش تگ
     */
    public function edit(Tag $tag): View
    {
        return view('admin.tags.edit', compact('tag'));
    }

    /**
     * به‌روزرسانی تگ
     */
    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate($this->rules($tag->id), $this->messages());

        $tag->update($data);

        return redirect()
            ->route('admin.tags.index')
            ->with('success', 'تگ با موفقیت به‌روزرسانی شد.');
    }

    /**
     * حذف تگ (ارتباط pivot به صورت خودکار پاک می‌شود)
     */
    public function destroy(Tag $tag): RedirectResponse
    {
        $tag->posts()->detach();
        $tag->delete();

        return redirect()
            ->route('admin.tags.index')
            ->with('success', 'تگ با موفقیت حذف شد.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'name'        => ['required', 'string', 'min:2', 'max:50'],
            'slug'        => ['nullable', 'string', 'max:60', Rule::unique('tags', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:300'],
            'color'       => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            // سئوی اختصاصی برچسب (۲۰۲۶-۱۱-۱۳)؛ سقف ۲۵۵ چون داده‌ی منتقل‌شده از سایت قبلی تا ~۱۷۰ نویسه توضیح دارد
            'meta_title'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => 'نام تگ الزامی است.',
            'name.min'      => 'نام تگ باید حداقل ۲ کاراکتر باشد.',
            'name.max'      => 'نام تگ نباید بیشتر از ۵۰ کاراکتر باشد.',
            'slug.unique'   => 'این slug قبلاً استفاده شده است.',
            'color.regex'   => 'رنگ باید در فرمت هگز باشد (مثال: #FF5733).',
            'meta_title.max'       => 'عنوان SEO نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            'meta_description.max' => 'توضیحات SEO نباید بیشتر از ۲۵۵ کاراکتر باشد.',
        ];
    }
}
