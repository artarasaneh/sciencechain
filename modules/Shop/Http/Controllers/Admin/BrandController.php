<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Shop\Models\Brand;

/**
 * مدیریت برندها (نام، لوگو، توضیح، فعال/غیرفعال).
 */
class BrandController extends Controller
{
    /** لیست برندها */
    public function index(): View
    {
        $brands = Brand::withCount('products')->orderBy('order_column')->orderBy('name')->paginate(30);

        return view('shop::admin.brands.index', compact('brands'));
    }

    /** فرم برند جدید */
    public function create(): View
    {
        return view('shop::admin.brands.form', ['brand' => new Brand(['is_active' => true])]);
    }

    /** ذخیره‌ی برند جدید */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['name']);
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }
        Brand::create($data);

        return redirect()->route('admin.shop.brands.index')->with('success', 'برند ایجاد شد.');
    }

    /** فرم ویرایش برند */
    public function edit(Brand $brand): View
    {
        return view('shop::admin.brands.form', compact('brand'));
    }

    /** به‌روزرسانی برند */
    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['name'], $brand->id);
        if ($request->boolean('remove_logo') && $brand->logo) {
            Storage::disk('public')->delete($brand->logo);
            $data['logo'] = null;
        }
        if ($request->hasFile('logo')) {
            if ($brand->logo) {
                Storage::disk('public')->delete($brand->logo);
            }
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }
        $brand->update($data);

        return redirect()->route('admin.shop.brands.index')->with('success', 'برند ذخیره شد.');
    }

    /** حذف برند (محصولات آن بدون برند می‌شوند) */
    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->logo) {
            Storage::disk('public')->delete($brand->logo);
        }
        $brand->delete();

        return redirect()->route('admin.shop.brands.index')->with('success', 'برند حذف شد.');
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'slug'         => ['nullable', 'string', 'max:120'],
            'description'  => ['nullable', 'string', 'max:3000'],
            'order_column' => ['nullable', 'integer', 'min:0'],
            'logo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['order_column'] = (int) ($data['order_column'] ?? 0);
        unset($data['logo']);

        return $data;
    }

    /** slug یکتا (از نام یا مقدار وارد‌شده) */
    private function uniqueSlug(string $slug, string $name, ?int $ignoreId = null): string
    {
        // slug با حفظ حروف فارسی (Str::slug حروف غیرلاتین را حذف می‌کند)
        $raw = mb_strtolower(trim($slug !== '' ? $slug : $name));
        $base = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $raw), '-') ?: 'brand';
        $candidate = $base;
        $i = 2;
        while (Brand::where('slug', $candidate)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $candidate = $base . '-' . $i++;
        }

        return $candidate;
    }
}
