<?php

namespace Modules\Shop\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductAttributeValue;
use Modules\Shop\Models\ProductTag;
use Modules\Shop\Models\ProductVariation;
use Modules\Shop\Repositories\Contracts\ProductRepositoryInterface;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepo,
    ) {}

    /**
     * ساخت محصول جدید با تصاویر، دسته‌بندی‌ها، برچسب‌ها و meta
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $data['slug'] = $this->generateSlug($data['title'], $data['slug'] ?? null);
            $data         = $this->applyPublishedAt($data);

            // آپلود تصاویر جدا می‌شود
            $images             = array_merge($data['images'] ?? [], $data['gallery_image_paths'] ?? []);
            $featuredImagePath  = $data['featured_image_path'] ?? null;
            $categories         = $data['category_ids'] ?? [];
            $tags               = $data['tag_names'] ?? [];
            $meta               = $data['meta'] ?? [];
            $variations         = $data['variations'] ?? [];
            $productAttributes  = $data['product_attributes'] ?? [];

            unset(
                $data['images'], $data['gallery_image_paths'], $data['featured_image_path'],
                $data['category_ids'], $data['tag_names'], $data['meta'],
                $data['variations'], $data['product_attributes']
            );

            $product = $this->productRepo->create($data);

            $this->syncCategories($product, $categories);
            $this->syncTags($product, $tags);
            $this->applyFeaturedImage($product, $featuredImagePath);
            $this->syncImages($product, $images);
            $this->syncAttributes($product, $productAttributes);
            $this->syncVariations($product, $variations);
            $this->saveMeta($product, $meta);

            return $product->load(['images', 'categories', 'tags', 'meta']);
        });
    }

    /**
     * به‌روزرسانی محصول موجود
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            if (isset($data['slug']) && $data['slug'] !== $product->slug) {
                $data['slug'] = $this->generateSlug($data['title'], $data['slug'], $product->id);
            }
            $data = $this->applyPublishedAt($data, $product);

            $images            = isset($data['images']) || isset($data['gallery_image_paths'])
                ? array_merge($data['images'] ?? [], $data['gallery_image_paths'] ?? [])
                : null;
            $featuredImagePath = $data['featured_image_path'] ?? null;
            $categories        = $data['category_ids'] ?? null;
            $tags              = $data['tag_names'] ?? null;
            $meta              = $data['meta'] ?? null;
            $variations        = $data['variations'] ?? null;
            $productAttributes = $data['product_attributes'] ?? null;

            unset(
                $data['images'], $data['gallery_image_paths'], $data['featured_image_path'],
                $data['category_ids'], $data['tag_names'], $data['meta'],
                $data['variations'], $data['product_attributes']
            );

            $this->productRepo->update($product, $data);

            if ($categories !== null) {
                $this->syncCategories($product, $categories);
            }
            if ($tags !== null) {
                $this->syncTags($product, $tags);
            }
            if (! empty($featuredImagePath)) {
                $this->applyFeaturedImage($product, $featuredImagePath);
            }
            if ($images !== null) {
                $this->syncImages($product, $images);
            }
            if ($productAttributes !== null) {
                $this->syncAttributes($product, $productAttributes);
            }
            if ($variations !== null) {
                $this->syncVariations($product, $variations);
            }
            if ($meta !== null) {
                $this->saveMeta($product, $meta);
            }

            return $product->load(['images', 'categories', 'tags', 'meta']);
        });
    }

    /**
     * حذف محصول و پاکسازی تصاویر
     */
    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product) {
            foreach ($product->images as $image) {
                if (! $this->isSharedLibraryFile($image->image_path)) {
                    Storage::disk('public')->delete($image->image_path);
                }
            }
            $this->productRepo->delete($product);

            // اسلاگ محصول soft-delete‌شده رو آزاد کن: ستون slug یک unique
            // index سطح-دیتابیسه (بدون شرط روی deleted_at)، پس بدون این
            // تغییر نام، هیچ محصول جدیدی نمی‌تونه دوباره از همون اسلاگ
            // استفاده کنه با اینکه محصول قبلی از دید کاربر حذف شده.
            $product->update(['slug' => $product->slug . '-deleted-' . $product->id]);
        });
    }

    /**
     * آپلود و resize تصاویر محصول
     *
     * @param  array<int, UploadedFile|string>  $files  فایل آپلودی مستقیم یا مسیر تصویر انتخاب‌شده از پیکر رسانه
     */
    public function syncImages(Product $product, array $files): void
    {
        foreach ($files as $index => $file) {
            $path = match (true) {
                $file instanceof UploadedFile => $this->storeImage($file),
                is_string($file) && $file !== '' => $file,
                default => null,
            };

            if ($path === null) {
                continue;
            }

            $product->images()->create([
                'image_path'   => $path,
                'alt'          => $product->title,
                'is_main'      => $index === 0 && $product->images()->count() === 0,
                'order_column' => $product->images()->count(),
            ]);
        }
    }

    /**
     * ثبت/تغییر تصویر شاخص محصول از یک مسیر انتخاب‌شده در پیکر رسانه.
     * چون «تصویر شاخص» یک ستون جدا نیست، همون سیستم گالری موجود
     * (product_images.is_main) رو استفاده می‌کنه — فقط با یک UI صریح و
     * مستقل به‌جای اینکه فقط از میان تصاویر گالری قابل‌انتخاب باشه.
     */
    public function applyFeaturedImage(Product $product, ?string $path): void
    {
        if (empty($path)) {
            return;
        }

        $product->images()->update(['is_main' => false]);

        $existing = $product->images()->where('image_path', $path)->first();
        if ($existing) {
            $existing->update(['is_main' => true]);

            return;
        }

        $product->images()->create([
            'image_path'   => $path,
            'alt'          => $product->title,
            'is_main'      => true,
            'order_column' => $product->images()->count(),
        ]);
    }

    /**
     * همگام‌سازی دسته‌بندی‌ها (many-to-many)
     *
     * @param  int[]  $categoryIds
     */
    public function syncCategories(Product $product, array $categoryIds): void
    {
        $product->categories()->sync($categoryIds);
    }

    /**
     * همگام‌سازی برچسب‌ها — ساخت برچسب جدید اگر وجود نداشته باشد
     *
     * @param  string[]  $tagNames
     */
    public function syncTags(Product $product, array $tagNames): void
    {
        $ids = collect($tagNames)
            ->filter()
            ->map(function (string $name) {
                return ProductTag::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name]
                )->id;
            })->all();

        $product->tags()->sync($ids);
    }

    /**
     * همگام‌سازی ویژگی‌های global انتخاب‌شده برای این محصول (تب «ویژگی‌ها»)
     *
     * @param  array<int|string, array<string, mixed>>  $productAttributes  attribute_id => ['enabled','value_ids','used_for_variations']
     */
    public function syncAttributes(Product $product, array $productAttributes): void
    {
        $product->attributeLinks()->delete();

        foreach ($productAttributes as $attributeId => $row) {
            $valueIds = array_values(array_filter(array_map('intval', $row['value_ids'] ?? [])));

            if (empty($row['enabled']) || empty($valueIds)) {
                continue;
            }

            $product->attributeLinks()->create([
                'attribute_id'         => (int) $attributeId,
                'value_ids'            => $valueIds,
                'used_for_variations'  => (bool) ($row['used_for_variations'] ?? false),
            ]);
        }
    }

    /**
     * همگام‌سازی تنوع‌های محصول (تب «متغیرها»). هر ردیف یا `value_ids`
     * (attribute_id => value_id ساختاریافته، از UI جدید) یا `attributes`
     * (name => value متنی، سازگاری با فرمت قدیمی) را می‌پذیرد و در هر دو
     * حالت روی ستون `attributes` به‌صورت name => value ذخیره می‌شود — همان
     * فرمتی که فرانت‌اند فروشگاه از قبل انتظار دارد.
     *
     * ⚠️ از ۲۰۲۶-۱۱-۲۶ ردیف‌ها **در جا** به‌روز می‌شوند و شناسه‌شان حفظ می‌شود (پیش از آن هر
     * ذخیره، همه‌ی متغیرها را حذف و از نو می‌ساخت ⇒ `variation_id` عوض می‌شد و تاریخچه‌ی انبار،
     * سبدهای باز، لیست علاقه و ارجاع سفارش‌ها می‌شکست). تطبیق با «کلید طبیعی» انجام می‌شود:
     * ترکیب ویژگی‌های همان متغیر (و SKU وقتی ویژگی ندارد).
     *
     * @param  array<int, array<string, mixed>>  $variations
     */
    public function syncVariations(Product $product, array $variations): void
    {
        if (empty($variations)) {
            return;
        }

        $valueMap = ProductAttributeValue::with('attribute')->get()->keyBy('id');

        /** @var \Illuminate\Support\Collection<string, ProductVariation> $existing */
        $existing = $product->variations()->get()->keyBy(fn (ProductVariation $v) => self::variationKey($v->attributes ?? [], $v->sku));
        $keptIds = [];

        foreach ($variations as $row) {
            $attributesJson = [];

            foreach ((array) ($row['value_ids'] ?? []) as $valueId) {
                $value = $valueMap->get((int) $valueId);
                if ($value) {
                    $attributesJson[$value->attribute->name] = $value->value;
                }
            }

            if (empty($attributesJson) && ! empty($row['attributes'])) {
                $attributesJson = $row['attributes'];
            }

            $manageStock = (bool) ($row['manage_stock'] ?? false);

            $payload = [
                'sku'           => $row['sku'] ?? null,
                'price'         => $row['price'],
                'compare_price' => $row['compare_price'] ?? null,
                'stock'         => $row['stock'] ?? 0,
                'manage_stock'  => $manageStock,
                // وقتی مدیریت موجودی روشنه، وضعیت از خودِ عدد موجودی محاسبه
                // می‌شه (دقیقاً همون منطق StockService برای محصول اصلی)، نه از
                // چیزی که کاربر دستی از دراپ‌داون انتخاب کرده — چون وقتی تعداد
                // مشخصه، «موجود/ناموجود» باید همیشه با آن عدد هماهنگ بماند.
                'stock_status'  => $manageStock
                    ? (($row['stock'] ?? 0) > 0 ? 'in_stock' : 'out_of_stock')
                    : ($row['stock_status'] ?? 'in_stock'),
                'weight'        => $row['weight'] ?? null,
                'is_default'    => (bool) ($row['is_default'] ?? false),
                'attributes'    => $attributesJson,
                'images'        => $this->mergeVariationGallery($this->resolveVariationImages($row), (array) ($row['gallery_paths'] ?? [])),
                'description'   => trim((string) ($row['description'] ?? '')) !== '' ? (string) $row['description'] : null,
                'is_active'     => (bool) ($row['is_active'] ?? false),
            ];

            $key = self::variationKey($attributesJson, $payload['sku']);
            $match = $existing->get($key);

            if ($match instanceof ProductVariation) {
                $match->update($payload);          // همان شناسه می‌ماند ⇒ سبد/سفارش/تاریخچه سالم
                $keptIds[] = (int) $match->getKey();

                continue;
            }

            $keptIds[] = (int) $product->variations()->create($payload)->getKey();
        }

        $this->removeMissingVariations($product, $keptIds);
    }

    /**
     * کلید طبیعیِ یک متغیر: ترکیب ویژگی‌هایش (مرتب‌شده) — همان چیزی که یک متغیر را برای
     * خریدار تعریف می‌کند. اگر ویژگی ندارد، از SKU استفاده می‌شود.
     *
     * @param  array<string, mixed>  $attributes
     * @param  string|null  $sku
     * @return string
     */
    private static function variationKey(array $attributes, ?string $sku = null): string
    {
        $attributes = array_map(fn ($v) => (string) $v, $attributes);
        ksort($attributes);

        $key = json_encode($attributes, JSON_UNESCAPED_UNICODE);

        return ($key === false || $key === '[]' || $key === '{}')
            ? 'sku:' . trim((string) $sku)
            : $key;
    }

    /**
     * متغیرهایی که دیگر در فرم نیستند.
     *
     * متغیری که جایی به آن ارجاع هست (سفارش، سبد، لیست علاقه، هشدار موجودی یا تاریخچه‌ی
     * انبار) **حذف نمی‌شود**، فقط غیرفعال می‌شود: کلید خارجی این جدول‌ها `nullOnDelete` است،
     * یعنی حذف فیزیکی یعنی پاک‌شدن تاریخچه‌ی انبار و گم‌شدن متغیرِ سبدهای باز
     * (`order_items` اصلاً کلید خارجی ندارد و ارجاعش معلق می‌شد). متغیر بدون هیچ ارجاعی
     * عادی حذف می‌شود تا جدول تمیز بماند.
     *
     * @param  Product  $product
     * @param  array<int, int>  $keptIds
     * @return void
     */
    private function removeMissingVariations(Product $product, array $keptIds): void
    {
        $missing = $product->variations()->whereNotIn('id', $keptIds === [] ? [0] : $keptIds)->get();

        foreach ($missing as $variation) {
            if ($this->variationIsReferenced((int) $variation->getKey())) {
                $variation->update(['is_active' => false, 'stock' => 0, 'stock_status' => 'out_of_stock']);

                continue;
            }

            $variation->delete();
        }
    }

    /**
     * آیا جایی به این متغیر ارجاع هست؟ (فقط جدول‌هایی که واقعاً در این نصب وجود دارند)
     *
     * @param  int  $variationId
     * @return bool
     */
    private function variationIsReferenced(int $variationId): bool
    {
        foreach (['order_items', 'cart_items', 'wishlists', 'stock_movements', 'stock_alerts'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            if (DB::table($table)->where('variation_id', $variationId)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * عکس اصلی متغیر (عضو اول) + گالری اختصاصی متغیر (بقیه‌ی اعضا) در همان ستون images.
     * بدون عکس اصلی، اولین عکس گالری عکس اصلی می‌شود؛ تکراری‌ها و مقادیر خالی حذف می‌شوند.
     *
     * @param  array<int, string>|null  $main
     * @param  array<int, mixed>  $galleryPaths
     * @return array<int, string>|null
     */
    private function mergeVariationGallery(?array $main, array $galleryPaths): ?array
    {
        $paths = array_values(array_unique(array_filter(
            array_merge($main ?? [], array_map(fn ($p) => is_string($p) ? trim($p) : '', $galleryPaths)),
            fn ($p) => $p !== ''
        )));

        return $paths === [] ? null : $paths;
    }

    /**
     * عکس اختصاصی یک ردیف تنوع را برمی‌گرداند: اگر عکس تازه آپلود شده،
     * ذخیره‌اش می‌کند (و عکس قبلی را از دیسک پاک می‌کند)؛ اگر «حذف عکس»
     * زده شده، عکس قبلی را پاک و خالی برمی‌گرداند؛ وگرنه همان عکس قبلی
     * (که کلاینت در یک فیلد مخفی برگردانده) را حفظ می‌کند. (از ۲۰۲۶-۱۱-۲۶ ردیف‌ها دیگر
     * حذف‌و‌بازسازی نمی‌شوند و در جا به‌روز می‌شوند، ولی همین فیلد مخفی همچنان منبع عکس قبلی است.)
     *
     * @param  array<string, mixed>  $row
     * @return array<int, string>|null
     */
    private function resolveVariationImages(array $row): ?array
    {
        $existingPath = $row['existing_image'] ?? null;
        $newImage     = $row['image'] ?? null;
        $pickedPath   = $row['image_path'] ?? null;

        // فقط فایل‌های زیر products/variations/ به‌صورت اختصاصی برای همین
        // متغیر آپلود شدن (نه از پیکر مشترک رسانه) — پس فقط همین‌ها امن‌اند
        // برای حذف خودکار از دیسک وقتی جایگزین می‌شن. فایلی که از کتابخانه‌ی
        // مشترک رسانه انتخاب شده ممکنه جای دیگه‌ای (گالری محصول، تصویر
        // شاخص، محصول دیگر) هم استفاده شده باشه، پس هرگز خودکار پاک نمی‌شه.
        $isDedicatedUpload = fn (?string $path): bool => (bool) $path && str_starts_with($path, 'products/variations/');

        if ($newImage instanceof UploadedFile) {
            if ($isDedicatedUpload($existingPath)) {
                Storage::disk('public')->delete($existingPath);
            }

            return [$this->storeImage($newImage, 'products/variations')];
        }

        if (! empty($pickedPath)) {
            if ($pickedPath !== $existingPath && $isDedicatedUpload($existingPath)) {
                Storage::disk('public')->delete($existingPath);
            }

            return [$pickedPath];
        }

        if (! empty($row['remove_image'])) {
            if ($isDedicatedUpload($existingPath)) {
                Storage::disk('public')->delete($existingPath);
            }

            return null;
        }

        return $existingPath ? [$existingPath] : null;
    }

    /**
     * ذخیره یا به‌روزرسانی اطلاعات SEO محصول
     *
     * @param  array<string, mixed>  $meta
     */
    public function saveMeta(Product $product, array $meta): void
    {
        $product->meta()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'meta_title'       => $meta['meta_title'] ?? null,
                'meta_description' => $meta['meta_description'] ?? null,
            ]
        );
    }

    /**
     * ست کردن تصویر اصلی
     */
    public function setMainImage(Product $product, int $imageId): void
    {
        $product->images()->update(['is_main' => false]);
        $product->images()->where('id', $imageId)->update(['is_main' => true]);
    }

    /**
     * حذف یک تصویر از گالری
     */
    public function deleteImage(Product $product, int $imageId): void
    {
        $image = $product->images()->findOrFail($imageId);

        if (! $this->isSharedLibraryFile($image->image_path)) {
            Storage::disk('public')->delete($image->image_path);
        }

        $image->delete();
    }

    /**
     * آیا این مسیر زیر کتابخانه‌ی مشترک رسانه (uploads/) است؟ — از وقتی
     * پیکر رسانه اضافه شد، یک فایل می‌تونه هم‌زمان تصویر شاخص یک محصول،
     * عکس یک متغیر، یا حتی تصویر یک پست دیگه باشه. پس حذف یک محصول یا
     * یک تصویر از گالری نباید خودکار فایل مشترک رو از دیسک پاک کنه —
     * فقط ارجاع (ردیف دیتابیس) پاک می‌شه؛ پاک‌سازی فیزیکی فایل‌های
     * بلااستفاده کار خودِ صفحه‌ی «رسانه»ست، نه این سرویس.
     */
    private function isSharedLibraryFile(?string $path): bool
    {
        return (bool) $path && str_starts_with($path, 'uploads/');
    }

    /** آپلود و resize تصویر در پوشه products (یا زیرپوشه‌ی دلخواه) */
    private function storeImage(UploadedFile $file, string $folder = 'products'): string
    {
        $filename  = Str::uuid() . '.webp';
        $directory = $folder . '/' . now()->format('Y/m');

        $image = Image::read($file->getRealPath())
            ->scaleDown(width: 1200, height: 1200)
            ->toWebp(quality: 85);

        Storage::disk('public')->put("{$directory}/{$filename}", $image);

        return "{$directory}/{$filename}";
    }

    /**
     * وقتی وضعیت «منتشرشده» است و هنوز published_at ثبت نشده (نه محصول
     * جدید نه محصول موجود)، همین لحظه رو به‌عنوان تاریخ انتشار ثبت می‌کنه.
     * صفحه‌ی فروشگاه فقط محصولاتی با published_at غیرخالی رو نشون می‌ده —
     * بدون این، فرم افزودن/ویرایش که اصلاً فیلدی برای این تاریخ نداره،
     * محصول منتشرشده رو برای همیشه از لیست فروشگاه مخفی نگه می‌داشت.
     */
    private function applyPublishedAt(array $data, ?Product $existing = null): array
    {
        $alreadySet = $existing?->published_at ?? ($data['published_at'] ?? null);

        if (($data['status'] ?? null) === 'published' && empty($alreadySet)) {
            $data['published_at'] = now();
        }

        return $data;
    }

    /**
     * ساخت slug یکتا — با language=null حروف فارسی/عربی حفظ می‌شن و به
     * انگلیسی ترجمه‌نویسی (transliterate) نمی‌شن؛ فقط فاصله‌ها به خط تیره
     * تبدیل و کاراکترهای غیرمجاز URL حذف می‌شن.
     */
    private function generateSlug(string $title, ?string $slug = null, ?int $ignoreId = null): string
    {
        $base  = Str::slug($slug ?: $title, '-', null);
        $final = $base;
        $i     = 1;

        while (
            Product::withTrashed()->where('slug', $final)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $final = "{$base}-{$i}";
            $i++;
        }

        return $final;
    }
}
