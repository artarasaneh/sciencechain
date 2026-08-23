<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Shop\Models\ProductAttribute;
use Modules\Shop\Models\ProductAttributeValue;

class AttributeController extends Controller
{
    /** @return View */
    public function index(): View
    {
        $attributes = ProductAttribute::withCount('values')->orderBy('order_column')->get();

        return view('shop::admin.attributes.index', compact('attributes'));
    }

    /** @return RedirectResponse */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'slug'          => ['nullable', 'string', 'max:100'],
            'type'          => ['required', 'in:text,select,color,size'],
            'is_filterable' => ['boolean'],
        ]);

        $data['slug']          = $this->uniqueSlug($data['slug'] ?? $data['name']);
        $data['is_filterable'] = $request->boolean('is_filterable');
        $data['order_column']  = ((int) ProductAttribute::max('order_column')) + 1;

        ProductAttribute::create($data);

        return redirect()->route('admin.shop.attributes.index')->with('success', 'ویژگی ایجاد شد.');
    }

    /** @return View */
    public function edit(ProductAttribute $attribute): View
    {
        $attribute->load('values');

        return view('shop::admin.attributes.edit', compact('attribute'));
    }

    /** @return RedirectResponse */
    public function update(Request $request, ProductAttribute $attribute): RedirectResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'slug'          => ['nullable', 'string', 'max:100'],
            'type'          => ['required', 'in:text,select,color,size'],
            'is_filterable' => ['boolean'],
        ]);

        if (! empty($data['slug']) && $data['slug'] !== $attribute->slug) {
            $data['slug'] = $this->uniqueSlug($data['slug'], $attribute->id);
        } else {
            unset($data['slug']);
        }

        $data['is_filterable'] = $request->boolean('is_filterable');

        $attribute->update($data);

        return redirect()->route('admin.shop.attributes.edit', $attribute)->with('success', 'ویژگی به‌روز شد.');
    }

    /** @return RedirectResponse */
    public function destroy(ProductAttribute $attribute): RedirectResponse
    {
        $attribute->delete();

        return redirect()->route('admin.shop.attributes.index')->with('success', 'ویژگی حذف شد.');
    }

    /** افزودن مقدار جدید به یک ویژگی (مثلاً یک رنگ یا سایز خاص) */
    public function storeValue(Request $request, ProductAttribute $attribute): RedirectResponse
    {
        $data = $request->validate([
            'value'      => ['required', 'string', 'max:100'],
            'color_code' => ['nullable', 'string', 'max:10'],
        ]);

        $attribute->values()->create([
            'value'        => $data['value'],
            'color_code'   => $data['color_code'] ?? null,
            'order_column' => ((int) $attribute->values()->max('order_column')) + 1,
        ]);

        return back()->with('success', 'مقدار افزوده شد.');
    }

    /** @return RedirectResponse */
    public function updateValue(Request $request, ProductAttribute $attribute, ProductAttributeValue $value): RedirectResponse
    {
        $data = $request->validate([
            'value'      => ['required', 'string', 'max:100'],
            'color_code' => ['nullable', 'string', 'max:10'],
        ]);

        $value->update($data);

        return back()->with('success', 'مقدار به‌روز شد.');
    }

    /** @return RedirectResponse */
    public function destroyValue(ProductAttribute $attribute, ProductAttributeValue $value): RedirectResponse
    {
        $value->delete();

        return back()->with('success', 'مقدار حذف شد.');
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug  = Str::slug($base) ?: Str::random(6);
        $final = $slug;
        $i     = 1;

        while (
            ProductAttribute::where('slug', $final)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $final = "{$slug}-{$i}";
            $i++;
        }

        return $final;
    }
}
