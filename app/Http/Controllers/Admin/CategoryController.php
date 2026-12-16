<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Support\AdminListLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryRepositoryInterface $categories) {}

    /**
     * لیست دسته‌بندی‌ها با نام والد، تعداد پست و قابلیت sort
     */
    public function index(Request $request): View
    {
        $allowedSorts = ['name', 'order_column', 'created_at', 'posts_count'];
        $sortBy  = in_array($request->get('sort_by'), $allowedSorts, true)
            ? $request->get('sort_by')
            : 'order_column';
        $sortDir = $request->get('sort_dir') === 'desc' ? 'desc' : 'asc';

        // سایت چندزبانه: هر دسته یک ردیف (زبان انتخاب‌شده‌ی فهرست)، نسخه‌های دیگرش در
        // ستون‌های زبان — بدون ماژول چندزبانگی همان کوئری قبلی
        $categories = AdminListLanguage::run(Category::class, fn () => Category::withCount('posts')
            ->with('parent:id,name')
            ->orderBy($sortBy, $sortDir)
            ->paginate(20)
            ->withQueryString());

        return view('admin.categories.index', compact('categories'));
    }

    /**
     * فرم ایجاد دسته‌بندی با لیست دسته‌های قابل انتخاب به عنوان والد
     */
    public function create(): View
    {
        $parents = Category::orderBy('name')->get(['id', 'name']);

        return view('admin.categories.create', compact('parents'));
    }

    /**
     * ذخیره دسته‌بندی جدید
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        $this->categories->create($data);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'دسته‌بندی با موفقیت ایجاد شد.');
    }

    /**
     * فرم ویرایش دسته‌بندی
     */
    public function edit(Category $category): View
    {
        // دسته‌های مجاز برای والد: همه به جز خود دسته و زیرمجموعه‌هایش
        $excludeIds   = array_merge([$category->id], $category->getAllChildrenIds());
        $parents      = Category::whereNotIn('id', $excludeIds)->orderBy('name')->get(['id', 'name']);

        return view('admin.categories.edit', compact('category', 'parents'));
    }

    /**
     * به‌روزرسانی دسته‌بندی با بررسی circular reference
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate($this->rules($category->id), $this->messages());

        // جلوگیری از circular reference: parent نمی‌تواند زیرمجموعه خودش باشد
        if (! empty($data['parent_id'])) {
            $childIds = $category->getAllChildrenIds();
            if (in_array((int) $data['parent_id'], $childIds, true)) {
                return back()
                    ->withInput()
                    ->withErrors(['parent_id' => 'دسته والد نمی‌تواند زیرمجموعه خود این دسته باشد.']);
            }
        }

        $this->categories->update($category->id, $data);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'دسته‌بندی با موفقیت به‌روزرسانی شد.');
    }

    /**
     * حذف دسته‌بندی با بررسی وابستگی‌ها
     * اگر زیرمجموعه یا پست فعال داشته باشد حذف نمی‌شود
     */
    public function destroy(Category $category): RedirectResponse
    {
        $childCount = $category->children()->count();
        if ($childCount > 0) {
            return back()->withErrors([
                'delete' => "این دسته‌بندی دارای {$childCount} زیرمجموعه است. ابتدا زیرمجموعه‌ها را حذف یا جابجا کنید.",
            ]);
        }

        $postCount = $category->posts()->count();
        if ($postCount > 0) {
            return back()->withErrors([
                'delete' => "این دسته‌بندی دارای {$postCount} پست است. ابتدا پست‌ها را به دسته دیگری منتقل کنید.",
            ]);
        }

        $this->categories->delete($category->id);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'دسته‌بندی با موفقیت حذف شد.');
    }

    /**
     * قوانین اعتبارسنجی مشترک بین store و update
     *
     * @return array<string, mixed>
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'name'        => ['required', 'string', 'min:2', 'max:100'],
            'slug'        => ['nullable', 'string', 'max:120', Rule::unique('categories', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:500'],
            'parent_id'   => ['nullable', 'integer', 'exists:categories,id'],
            'is_active'   => ['nullable', 'boolean'],
            'order_column' => ['nullable', 'integer', 'min:0'],
            'meta_title'       => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required'     => 'نام دسته‌بندی الزامی است.',
            'name.min'          => 'نام دسته‌بندی باید حداقل ۲ کاراکتر باشد.',
            'name.max'          => 'نام دسته‌بندی نباید بیشتر از ۱۰۰ کاراکتر باشد.',
            'slug.unique'       => 'این slug قبلاً استفاده شده است.',
            'slug.max'          => 'slug نباید بیشتر از ۱۲۰ کاراکتر باشد.',
            'parent_id.exists'  => 'دسته‌بندی والد انتخاب‌شده وجود ندارد.',
            'order_column.integer' => 'ترتیب باید عدد صحیح باشد.',
            'meta_title.max'       => 'عنوان SEO نباید بیشتر از ۶۰ کاراکتر باشد.',
            'meta_description.max' => 'توضیحات SEO نباید بیشتر از ۱۶۰ کاراکتر باشد.',
        ];
    }
}
