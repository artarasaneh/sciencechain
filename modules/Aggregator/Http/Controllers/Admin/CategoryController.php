<?php

namespace Modules\Aggregator\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggCategory;

/**
 * فاز ۶، بخش ۲.D — صفحه مدیریت درخت دسته‌بندی (لیست/ایجاد/ویرایش/جابه‌جایی
 * ترتیب) — چون صاحب سایت ممکن است بعداً دسته‌های جدیدی فراتر از ۱۴۳ دسته
 * اصلی اضافه کند، این صفحه فقط import-only/read-only نیست.
 */
class CategoryController extends Controller
{
    public function index(): View
    {
        $tree = AggCategory::tree();

        return view('aggregator::admin.categories.index', compact('tree'));
    }

    public function create(): View
    {
        $parents = AggCategory::flatTree();

        return view('aggregator::admin.categories.create', compact('parents'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        AggCategory::create($data);

        return redirect()->route('admin.aggregator.categories.index')->with('success', 'دسته‌بندی ایجاد شد.');
    }

    public function edit(AggCategory $category): View
    {
        $parents = AggCategory::flatTree();

        return view('aggregator::admin.categories.edit', compact('category', 'parents'));
    }

    public function update(Request $request, AggCategory $category): RedirectResponse
    {
        $data = $this->validated($request, $category);

        $category->update($data);

        return redirect()->route('admin.aggregator.categories.index')->with('success', 'دسته‌بندی به‌روزرسانی شد.');
    }

    public function destroy(AggCategory $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'دسته‌بندی حذف شد.');
    }

    /** جابه‌جایی ترتیب یک دسته با خواهر/برادر بلافصل خودش (بالا/پایین) در همان سطح والد */
    public function move(Request $request, AggCategory $category): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $sibling = AggCategory::where('parent_id', $category->parent_id)
            ->where('id', '!=', $category->id)
            ->when($direction === 'up', fn ($q) => $q->where('order', '<=', $category->order)->orderByDesc('order'))
            ->when($direction === 'down', fn ($q) => $q->where('order', '>=', $category->order)->orderBy('order'))
            ->first();

        if ($sibling) {
            [$categoryOrder, $siblingOrder] = [$category->order, $sibling->order];
            $category->update(['order' => $siblingOrder]);
            $sibling->update(['order' => $categoryOrder]);
        }

        return back()->with('success', 'ترتیب به‌روزرسانی شد.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?AggCategory $category = null): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'parent_id'   => ['nullable', 'integer', 'exists:agg_categories,id'],
            'image'       => ['nullable', 'url', 'max:2000'],
            'order'       => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
        ]);

        if ($category && (int) $data['parent_id'] === $category->id) {
            $data['parent_id'] = null;
        }

        $data['is_featured'] = $request->boolean('is_featured');
        $data['order'] = $data['order'] ?? 0;
        $data['slug'] = Str::slug($data['name']) ?: ('category-' . Str::random(8));

        return $data;
    }
}
