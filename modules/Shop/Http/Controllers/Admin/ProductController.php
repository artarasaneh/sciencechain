<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Http\Requests\Admin\StoreProductRequest;
use Modules\Shop\Http\Requests\Admin\UpdateProductRequest;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductAttribute;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Repositories\Contracts\ProductRepositoryInterface;
use Modules\Shop\Services\ProductService;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $service,
        private readonly ProductRepositoryInterface $repo,
    ) {}

    /** @return View */
    public function index(Request $request): View
    {
        $filters  = $request->only(['search', 'status', 'category_id', 'is_featured']);
        $products = $this->repo->getAll($filters, 20);

        $categories = ProductCategory::flatTree();
        $statuses   = [
            'draft'     => 'پیش‌نویس',
            'published' => 'منتشرشده',
            'archived'  => 'آرشیو',
        ];

        return view('shop::admin.products.index', compact('products', 'filters', 'categories', 'statuses'));
    }

    /** @return View */
    public function create(): View
    {
        $categories = ProductCategory::flatTree();
        $attributes = ProductAttribute::with('values')->orderBy('order_column')->get();

        return view('shop::admin.products.create', compact('categories', 'attributes'));
    }

    /** @return RedirectResponse */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['manage_stock']    = $request->boolean('manage_stock', true);
        $data['is_featured']     = $request->boolean('is_featured');
        $data['is_downloadable'] = $request->boolean('is_downloadable');
        $data['images']          = $request->file('images', []);
        $data['category_ids']    = $request->input('category_ids', []);
        $data['tag_names']       = array_filter(explode(',', $request->input('tags', '')));
        $data['meta']            = $request->input('meta', []);
        $data['variations']      = $request->input('variations', []);

        $product = $this->service->create($data);

        return redirect()->route('admin.shop.products.edit', $product)
            ->with('success', 'محصول با موفقیت ایجاد شد.');
    }

    /** @return View */
    public function show(Product $product): View
    {
        $product->load(['images', 'categories', 'tags', 'variations', 'meta']);

        return view('shop::admin.products.show', compact('product'));
    }

    /** @return View */
    public function edit(Product $product): View
    {
        $product->load(['images', 'categories', 'tags', 'variations', 'meta']);

        $categories     = ProductCategory::flatTree();
        $attributes     = ProductAttribute::with('values')->orderBy('order_column')->get();
        $selectedCatIds = $product->categories->pluck('id')->toArray();
        $tagNames       = $product->tags->pluck('name')->implode(', ');

        return view('shop::admin.products.edit', compact(
            'product', 'categories', 'attributes', 'selectedCatIds', 'tagNames'
        ));
    }

    /** @return RedirectResponse */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $data['manage_stock']    = $request->boolean('manage_stock', true);
        $data['is_featured']     = $request->boolean('is_featured');
        $data['is_downloadable'] = $request->boolean('is_downloadable');
        $data['images']          = $request->file('images', []);
        $data['category_ids']    = $request->input('category_ids', []);
        $data['tag_names']       = array_filter(explode(',', $request->input('tags', '')));
        $data['meta']            = $request->input('meta', []);
        $data['variations']      = $request->input('variations', []);

        $this->service->update($product, $data);

        return redirect()->route('admin.shop.products.edit', $product)
            ->with('success', 'تغییرات ذخیره شد.');
    }

    /** @return RedirectResponse */
    public function destroy(Product $product): RedirectResponse
    {
        $this->service->delete($product);

        return redirect()->route('admin.shop.products.index')
            ->with('success', 'محصول حذف شد.');
    }

    /** تغییر تصویر اصلی */
    public function setMainImage(Request $request, Product $product): RedirectResponse
    {
        $request->validate(['image_id' => ['required', 'exists:product_images,id']]);

        $this->service->setMainImage($product, (int) $request->image_id);

        return back()->with('success', 'تصویر اصلی تغییر کرد.');
    }

    /** حذف یک تصویر از گالری */
    public function deleteImage(Product $product, int $imageId): RedirectResponse
    {
        $this->service->deleteImage($product, $imageId);

        return back()->with('success', 'تصویر حذف شد.');
    }
}
