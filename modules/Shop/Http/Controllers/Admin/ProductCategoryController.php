<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminListLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Services\CategoryService;

class ProductCategoryController extends Controller
{
    public function __construct(private readonly CategoryService $service) {}

    /** @return View */
    public function index(): View
    {
        // سایت چندزبانه: هر دسته‌ی محصول یک ردیف (زبان انتخاب‌شده‌ی فهرست)، نسخه‌های دیگرش در
        // ستون‌های زبان — بدون ماژول چندزبانگی همان کوئری قبلی
        // withQueryString: بدون آن صفحه‌ی ۲ زبان انتخاب‌شده را گم می‌کرد
        $categories = AdminListLanguage::run(
            ProductCategory::class,
            fn () => ProductCategory::with('parent')->ordered()->paginate(30)->withQueryString()
        );

        return view('shop::admin.categories.index', compact('categories'));
    }

    /** @return View */
    public function create(): View
    {
        $parents = ProductCategory::flatTree();

        return view('shop::admin.categories.create', compact('parents'));
    }

    /** @return RedirectResponse */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:100'],
            'slug'             => ['nullable', 'string', 'max:100'],
            'parent_id'        => ['nullable', 'exists:product_categories,id'],
            'description'      => ['nullable', 'string'],
            'meta_title'       => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'order_column'     => ['nullable', 'integer', 'min:0'],
            'is_active'        => ['boolean'],
            'image'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $this->service->create($data);

        return redirect()->route('admin.shop.categories.index')
            ->with('success', 'دسته‌بندی ایجاد شد.');
    }

    /** @return View */
    public function edit(ProductCategory $category): View
    {
        $parents = ProductCategory::flatTree($category->id);

        return view('shop::admin.categories.edit', compact('category', 'parents'));
    }

    /** @return RedirectResponse */
    public function update(Request $request, ProductCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:100'],
            'slug'             => ['nullable', 'string', 'max:100'],
            'parent_id'        => ['nullable', 'exists:product_categories,id'],
            'description'      => ['nullable', 'string'],
            'meta_title'       => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'order_column'     => ['nullable', 'integer', 'min:0'],
            'is_active'        => ['boolean'],
            'image'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            // حذف عکس قدیمی
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $this->service->update($category, $data);

        return redirect()->route('admin.shop.categories.index')
            ->with('success', 'دسته‌بندی به‌روز شد.');
    }

    /** @return RedirectResponse */
    public function destroy(ProductCategory $category): RedirectResponse
    {
        $this->service->delete($category);

        return redirect()->route('admin.shop.categories.index')
            ->with('success', 'دسته‌بندی حذف شد.');
    }
}
