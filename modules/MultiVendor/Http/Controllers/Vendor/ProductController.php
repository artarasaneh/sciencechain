<?php

namespace Modules\MultiVendor\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Models\ProductImage;

class ProductController extends Controller
{
    /** لیست محصولات فروشنده */
    public function index(Request $request): View
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        // اگر Livewire نصب است از component استفاده می‌شود وگرنه fallback
        return view('multi-vendor::vendor.products.index', compact('vendor'));
    }

    /** فرم محصول جدید */
    public function create(Request $request): View
    {
        $categories = ProductCategory::where('is_active', true)->orderBy('name')->get();

        return view('multi-vendor::vendor.products.create', compact('categories'));
    }

    /** ذخیره محصول جدید */
    public function store(Request $request): RedirectResponse
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        $data = $request->validate([
            'title'             => 'required|string|max:250',
            'description'       => 'nullable|string',
            'short_description' => 'nullable|string|max:500',
            'price'             => 'required|integer|min:0',
            'compare_price'     => 'nullable|integer|min:0',
            'sku'               => 'nullable|string|max:100|unique:products,sku',
            'stock'             => 'required|integer|min:0',
            'categories'        => 'nullable|array',
            'categories.*'      => 'exists:product_categories,id',
            'images'            => 'nullable|array',
            'images.*'          => 'image|max:4096',
        ]);

        $requireApproval = config('multi-vendor.product_approval_required', false);

        $product = Product::create([
            'seller_id'         => $vendor->user_id,
            'title'             => $data['title'],
            'slug'              => \Illuminate\Support\Str::slug($data['title']) . '-' . uniqid(),
            'description'       => $data['description']       ?? null,
            'short_description' => $data['short_description'] ?? null,
            'price'             => $data['price'],
            'compare_price'     => $data['compare_price']     ?? null,
            'sku'               => $data['sku']               ?? null,
            'stock'             => $data['stock'],
            'manage_stock'      => true,
            'stock_status'      => $data['stock'] > 0 ? 'in_stock' : 'out_of_stock',
            'status'            => $requireApproval ? 'draft' : 'published',
            'published_at'      => $requireApproval ? null : now(),
        ]);

        if (! empty($data['categories'])) {
            $product->categories()->sync($data['categories']);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $i => $file) {
                $path = $file->store("products/{$product->id}", 'public');
                ProductImage::create([
                    'product_id' => $product->id,
                    'path'       => $path,
                    'is_main'    => $i === 0,
                    'order_column'=> $i,
                ]);
            }
        }

        return redirect()->route('vendor.products.index')
            ->with('success', $requireApproval
                ? 'محصول ثبت شد و در انتظار تایید ادمین است.'
                : 'محصول با موفقیت منتشر شد.');
    }

    /** فرم ویرایش محصول */
    public function edit(Request $request, Product $product): View
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');
        abort_unless($product->seller_id === $vendor->user_id, 403);

        $categories = ProductCategory::where('is_active', true)->orderBy('name')->get();
        $selected   = $product->categories->pluck('id')->toArray();

        return view('multi-vendor::vendor.products.edit', compact('product', 'categories', 'selected'));
    }

    /** ذخیره تغییرات محصول */
    public function update(Request $request, Product $product): RedirectResponse
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');
        abort_unless($product->seller_id === $vendor->user_id, 403);

        $data = $request->validate([
            'title'             => 'required|string|max:250',
            'description'       => 'nullable|string',
            'short_description' => 'nullable|string|max:500',
            'price'             => 'required|integer|min:0',
            'compare_price'     => 'nullable|integer|min:0',
            'sku'               => 'nullable|string|max:100|unique:products,sku,' . $product->id,
            'stock'             => 'required|integer|min:0',
            'categories'        => 'nullable|array',
        ]);

        $product->update($data + ['stock_status' => $data['stock'] > 0 ? 'in_stock' : 'out_of_stock']);
        $product->categories()->sync($data['categories'] ?? []);

        return redirect()->route('vendor.products.index')->with('success', 'محصول بروزرسانی شد.');
    }

    /** حذف محصول */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');
        abort_unless($product->seller_id === $vendor->user_id, 403);

        $product->delete();

        return redirect()->route('vendor.products.index')->with('success', 'محصول حذف شد.');
    }
}
