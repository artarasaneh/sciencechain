<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminListLanguage;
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
        // سایت چندزبانه: هر محصول یک ردیف (زبان انتخاب‌شده‌ی فهرست)، نسخه‌های دیگرش در
        // ستون‌های زبان — بدون ماژول چندزبانگی همان کوئری قبلی
        $products = AdminListLanguage::run(Product::class, fn () => $this->repo->getAll($filters, 20));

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
        [$selectedAttributesData, $variationsData] = $this->buildAttributesVariationsData(null, $attributes);

        $brands = \Modules\Shop\Models\Brand::orderBy('order_column')->orderBy('name')->get(['id', 'name']);

        return view('shop::admin.products.create', compact(
            'categories', 'attributes', 'selectedAttributesData', 'variationsData', 'brands'
        ));
    }

    /** @return RedirectResponse */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['manage_stock']       = $request->boolean('manage_stock', true);
        $data['is_featured']        = $request->boolean('is_featured');
        $data['is_downloadable']    = $request->boolean('is_downloadable');
        $data['images']              = $request->file('images', []);
        $data['gallery_image_paths'] = array_filter($request->input('gallery_image_paths', []));
        $data['featured_image_path'] = $request->input('featured_image_path');
        $data['category_ids']        = $request->input('category_ids', []);
        $data['tag_names']           = array_filter(explode(',', $request->input('tags', '')));
        $data['meta']                = $request->input('meta', []);
        $data['variations']          = $this->mergeVariationImages($request, $request->input('variations', []));
        $data['product_attributes']  = $request->input('product_attributes', []);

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
        $product->load(['images', 'categories', 'tags', 'variations', 'meta', 'attributeLinks']);

        $categories     = ProductCategory::flatTree();
        $attributes     = ProductAttribute::with('values')->orderBy('order_column')->get();
        $selectedCatIds = $product->categories->pluck('id')->toArray();
        $tagNames       = $product->tags->pluck('name')->implode(', ');
        [$selectedAttributesData, $variationsData] = $this->buildAttributesVariationsData($product, $attributes);

        $brands = \Modules\Shop\Models\Brand::orderBy('order_column')->orderBy('name')->get(['id', 'name']);

        return view('shop::admin.products.edit', compact(
            'product', 'categories', 'attributes', 'selectedCatIds', 'tagNames',
            'selectedAttributesData', 'variationsData', 'brands'
        ));
    }

    /** @return RedirectResponse */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $data['manage_stock']       = $request->boolean('manage_stock', true);
        $data['is_featured']        = $request->boolean('is_featured');
        $data['is_downloadable']    = $request->boolean('is_downloadable');
        $data['images']              = $request->file('images', []);
        $data['gallery_image_paths'] = array_filter($request->input('gallery_image_paths', []));
        $data['featured_image_path'] = $request->input('featured_image_path');
        $data['category_ids']        = $request->input('category_ids', []);
        $data['tag_names']           = array_filter(explode(',', $request->input('tags', '')));
        $data['meta']                = $request->input('meta', []);
        $data['variations']          = $this->mergeVariationImages($request, $request->input('variations', []));
        $data['product_attributes']  = $request->input('product_attributes', []);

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

    /**
     * فایل عکس آپلودشده‌ی هر ردیف تنوع را (که چون فایل است در
     * `$request->input()` نیست) داخل همان ردیف قرار می‌دهد تا سرویس یک‌جا
     * به آن دسترسی داشته باشد.
     *
     * @param  array<int, array<string, mixed>>  $variations
     * @return array<int, array<string, mixed>>
     */
    private function mergeVariationImages(Request $request, array $variations): array
    {
        foreach ($request->file('variations', []) as $index => $files) {
            if (! empty($files['image']) && isset($variations[$index])) {
                $variations[$index]['image'] = $files['image'];
            }
        }

        return $variations;
    }

    /**
     * دیتای اولیه‌ی کامپوننت Alpine تب‌های «ویژگی‌ها»/«متغیرها» را می‌سازد:
     * ویژگی‌های از قبل انتخاب‌شده‌ی این محصول (از pivot)، و تنوع‌های موجودش را
     * به شکل attribute_id => value_id بازسازی می‌کند (چون خودِ تنوع فقط
     * name=>value متنی ذخیره می‌کند، برای سازگاری با فرانت‌اند فروشگاه).
     *
     * @param  \Illuminate\Support\Collection<int, \Modules\Shop\Models\ProductAttribute>  $attributes
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    private function buildAttributesVariationsData(?Product $product, $attributes): array
    {
        $selected       = [];
        $variationsData = [];

        if (! $product) {
            return [$selected, $variationsData];
        }

        foreach ($product->attributeLinks as $link) {
            $selected[$link->attribute_id] = [
                'value_ids'           => array_values(array_map('intval', $link->value_ids ?? [])),
                'used_for_variations' => (bool) $link->used_for_variations,
                'open'                => true,
            ];
        }

        // نگاشت «نام ویژگی» + «متن مقدار» ← شناسه‌ها، برای بازسازی attrValues هر تنوع
        $valueLookup = [];
        foreach ($attributes as $attr) {
            foreach ($attr->values as $val) {
                $valueLookup[$attr->name][$val->value] = ['attribute_id' => $attr->id, 'value_id' => $val->id];
            }
        }

        foreach ($product->variations as $variation) {
            $attrValues = [];
            foreach ((array) ($variation->attributes ?? []) as $name => $text) {
                if (isset($valueLookup[$name][$text])) {
                    $match                             = $valueLookup[$name][$text];
                    $attrValues[$match['attribute_id']] = $match['value_id'];
                }
            }

            $imagePath = $variation->images[0] ?? null;

            $variationsData[] = [
                '_key'              => 'v' . $variation->id,
                'sku'               => $variation->sku,
                'price'             => $variation->price,
                'compare_price'     => $variation->compare_price,
                'stock'             => $variation->stock,
                'manage_stock'      => (bool) $variation->manage_stock,
                'stock_status'      => $variation->stock_status,
                'weight'            => $variation->weight,
                'is_default'        => (bool) $variation->is_default,
                'is_active'         => (bool) $variation->is_active,
                'attrValues'        => $attrValues,
                'existingImagePath' => $imagePath,
                'existingImageUrl'  => $imagePath ? asset('storage/' . $imagePath) : null,
                'previewUrl'        => null,
                'removeImage'       => false,
                // عضو اول images = «عکس متغیر» بالا؛ بقیه = گالری متغیر
                'gallery'           => collect(array_slice((array) ($variation->images ?? []), 1))
                    ->filter()
                    ->map(fn ($path) => ['path' => $path, 'url' => asset('storage/' . $path)])
                    ->values()
                    ->all(),
                'description'       => (string) ($variation->description ?? ''),
            ];
        }

        return [$selected, $variationsData];
    }
}
