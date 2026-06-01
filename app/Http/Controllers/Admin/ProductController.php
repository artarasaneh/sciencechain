<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly MediaService $mediaService) {}

    /**
     * لیست محصولات با جستجو و صفحه‌بندی
     */
    public function index(Request $request): View
    {
        $query = Product::latest();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $products = $query->paginate(15)->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    /**
     * فرم ایجاد محصول جدید
     */
    public function create(): View
    {
        return view('admin.products.create');
    }

    /**
     * ذخیره محصول جدید با آپلود عکس شاخص و گالری
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        if ($request->hasFile('image')) {
            $uploaded    = $this->mediaService->uploadImage($request->file('image'), 'products');
            $data['image'] = $uploaded['original'];
        }

        $gallery = [];
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $uploaded  = $this->mediaService->uploadImage($file, 'products/gallery');
                $gallery[] = $uploaded['original'];
            }
        }
        $data['gallery'] = $gallery ?: null;

        $slug = Str::slug($data['title']);
        $data['slug'] = $this->uniqueSlug($slug);

        unset($data['gallery_images']);

        Product::create($data);

        return redirect()->route('admin.products.index')
            ->with('success', 'محصول با موفقیت ایجاد شد.');
    }

    /**
     * ریدایرکت به edit
     */
    public function show(Product $product): RedirectResponse
    {
        return redirect()->route('admin.products.edit', $product);
    }

    /**
     * فرم ویرایش محصول
     */
    public function edit(Product $product): View
    {
        return view('admin.products.edit', compact('product'));
    }

    /**
     * به‌روزرسانی محصول
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate($this->rules($product->id));

        if ($request->hasFile('image')) {
            if ($product->image) {
                $this->mediaService->deleteImage($product->image);
            }
            $uploaded    = $this->mediaService->uploadImage($request->file('image'), 'products');
            $data['image'] = $uploaded['original'];
        } else {
            unset($data['image']);
        }

        $gallery = $product->gallery ?? [];
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $uploaded  = $this->mediaService->uploadImage($file, 'products/gallery');
                $gallery[] = $uploaded['original'];
            }
        }
        $data['gallery'] = $gallery ?: null;

        unset($data['gallery_images']);

        $product->update($data);

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'محصول با موفقیت به‌روزرسانی شد.');
    }

    /**
     * حذف یک تصویر از گالری محصول
     */
    public function removeGalleryImage(Product $product, int $index): RedirectResponse
    {
        $gallery = $product->gallery ?? [];

        if (isset($gallery[$index])) {
            $this->mediaService->deleteImage($gallery[$index]);
            array_splice($gallery, $index, 1);
            $product->update(['gallery' => $gallery ?: null]);
        }

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'تصویر از گالری حذف شد.');
    }

    /**
     * حذف محصول و تمام تصاویر آن
     */
    public function destroy(Product $product): RedirectResponse
    {
        if ($product->image) {
            $this->mediaService->deleteImage($product->image);
        }

        foreach ($product->gallery ?? [] as $path) {
            $this->mediaService->deleteImage($path);
        }

        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'محصول با موفقیت حذف شد.');
    }

    /**
     * قوانین اعتبارسنجی فرم محصول
     *
     * @return array<string, mixed>
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'title'            => ['required', 'string', 'max:255'],
            'sku'              => ['nullable', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description'      => ['nullable', 'string'],
            'price'            => ['required', 'integer', 'min:0'],
            'compare_price'    => ['nullable', 'integer', 'min:0'],
            'image'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'gallery_images'   => ['nullable', 'array', 'max:10'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'stock'            => ['required', 'integer', 'min:0'],
            'status'           => ['required', 'in:published,draft,archived'],
        ];
    }

    /**
     * ساخت slug یکتا
     */
    private function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $original = $slug;
        $counter  = 1;

        while (
            Product::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $original . '-' . $counter++;
        }

        return $slug;
    }
}
