<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use App\Models\Concerns\HasGlobalPermalink;

class Product extends Model
{
    use SoftDeletes, HasGlobalPermalink;

    protected $fillable = [
        'seller_id', 'brand_id', 'title', 'slug', 'description', 'short_description',
        'price', 'compare_price', 'cost_price', 'sku', 'barcode',
        'stock', 'manage_stock', 'stock_status', 'weight', 'dimensions',
        'is_featured', 'is_downloadable', 'status', 'published_at',
        'tax_class_id', 'views_count',
    ];

    protected $casts = [
        'price'           => 'integer',
        'compare_price'   => 'integer',
        'cost_price'      => 'integer',
        'stock'           => 'integer',
        'manage_stock'    => 'boolean',
        'is_featured'     => 'boolean',
        'is_downloadable' => 'boolean',
        'views_count'     => 'integer',
        'dimensions'      => 'array',
        'published_at'    => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    /** @return BelongsTo<\App\Models\User, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'seller_id');
    }

    /** @return HasMany<ProductImage> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('order_column');
    }

    /** @return HasOne<ProductImage> */
    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_main', true);
    }

    /** @return BelongsToMany<ProductCategory> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ProductCategory::class, 'category_product', 'product_id', 'product_category_id');
    }

    /** @return BelongsToMany<ProductTag> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ProductTag::class, 'product_tag_pivot', 'product_id', 'product_tag_id');
    }

    /** @return HasMany<ProductVariation> */
    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class)->orderBy('id');
    }

    /** @return HasMany<ProductAttributeProduct> */
    public function attributeLinks(): HasMany
    {
        return $this->hasMany(ProductAttributeProduct::class)->orderBy('id');
    }

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Brand, $this> */
    public function brand(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * برندهای محصول از ویژگی‌ای به نام «برند»/Brand (سیستم ویژگی‌های محصول؛ جدول برند جدا وجود ندارد).
     * نیازمند eager-load شدن `attributeLinks.attribute.values` برای جلوگیری از N+1.
     *
     * @return array<int,array{id:int,name:string,attribute_id:int,slug?:string,logo_url?:?string,description?:string}>
     */
    public function brandValues(): array
    {
        // برند واقعی (جدول brands) اولویت دارد؛ فقط برند فعال
        $b = $this->relationLoaded('brand') ? $this->brand : ($this->brand_id ? $this->brand()->first() : null);
        if ($b && $b->is_active) {
            return [['id' => (int) $b->id, 'name' => (string) $b->name, 'attribute_id' => 0, 'slug' => (string) $b->slug,
                'logo_url' => $b->logo_url, 'description' => (string) ($b->description ?? '')]];
        }

        // پشتیبان: ویژگی محصول به نام «برند»/Brand
        $out = [];
        foreach ($this->attributeLinks as $link) {
            $attr = $link->attribute;
            if (! $attr || ! in_array(mb_strtolower(trim((string) $attr->name)), ['برند', 'brand'], true)) {
                continue;
            }
            foreach ($attr->values as $v) {
                if (in_array($v->id, (array) $link->value_ids, true)) {
                    $out[] = ['id' => (int) $v->id, 'name' => (string) $v->value, 'attribute_id' => (int) $attr->id];
                }
            }
        }

        return $out;
    }

    /** @return HasOne<ProductMeta> */
    public function meta(): HasOne
    {
        return $this->hasOne(ProductMeta::class);
    }

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<TaxClass, $this> */
    public function taxClass(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    /** @return HasMany<StockMovement> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->orderByDesc('id');
    }

    /** @return HasMany<OrderItem> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<ProductReview> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /**
     * منتشرشده در فروشگاه: وضعیت «منتشرشده»، بی محصولی که ماژولش آن را در صفحه‌های خودش می‌فروشد (محصول
     * دوره، `CatalogExclusions`، ۲۰۲۶-۱۲-۰۸). هر فهرست و جستجوی فروشگاه از همین scope می‌گذرد؛ سبد، سفارش
     * و پنل نه.
     */
    public function scopePublished(Builder $query): Builder
    {
        $query->where('status', 'published');
        \Modules\Shop\Support\CatalogExclusions::apply($query);

        return $query;
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_status', 'in_stock');
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
              ->orWhere('sku', 'like', "%{$term}%")
              ->orWhere('short_description', 'like', "%{$term}%");
        });
    }

    /** محصولات تخفیف‌دار: compare_price پر است و از price بزرگ‌تر */
    public function scopeOnSale(Builder $query): Builder
    {
        return $query->whereNotNull('compare_price')
                     ->whereColumn('compare_price', '>', 'price');
    }

    /** پر بازدیدترین محصولات */
    public function scopeMostViewed(Builder $query): Builder
    {
        return $query->orderByDesc('views_count');
    }

    /** بهترین امتیاز: میانگین نظرات تأییدشده، نزولی */
    public function scopeTopRated(Builder $query): Builder
    {
        return $query
            ->whereHas('reviews', fn ($q) => $q->where('status', 'approved'))
            ->withAvg(['reviews' => fn ($q) => $q->where('status', 'approved')], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('status', 'approved')])
            ->orderByDesc('reviews_avg_rating');
    }

    /** پر فروش‌ترین بر اساس مجموع تعداد فروش در order_items */
    public function scopeBestSelling(Builder $query): Builder
    {
        return $query->withSum('orderItems as total_sold', 'quantity')
                     ->orderByDesc('total_sold');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('categories', fn ($q) => $q->where('product_categories.id', $filters['category_id']));
        }

        if (isset($filters['is_featured'])) {
            $query->where('is_featured', (bool) $filters['is_featured']);
        }

        return $query;
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /** قیمت فرمت‌شده فارسی */
    public function getFormattedPriceAttribute(): string
    {
        return \App\Support\Price::number($this->price) . ' تومان';
    }

    /** درصد تخفیف نسبت به قیمت مقایسه */
    public function getDiscountPercentAttribute(): int
    {
        if (! $this->compare_price || $this->compare_price <= $this->price) {
            return 0;
        }

        return (int) round((($this->compare_price - $this->price) / $this->compare_price) * 100);
    }

    /**
     * تصویر جایگزین محلی برای محصول بی‌تصویر (۲۰۲۶-۱۲-۰۸): مربع خاکستری با نماد تصویر. قبلاً آدرس
     * `via.placeholder.com` با عنوان محصول در آدرس بود: درخواست بیرونی، عنوان به سرویس دیگر، و آن سرویس
     * دیگر پاسخ نمی‌دهد ⇒ تصویر شکسته.
     */
    public const PLACEHOLDER_IMAGE = 'data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20400%20400%22%3E'
        . '%3Crect%20width%3D%22400%22%20height%3D%22400%22%20fill%3D%22%23f1f3f5%22%2F%3E'
        . '%3Crect%20x%3D%22135%22%20y%3D%22145%22%20width%3D%22130%22%20height%3D%22110%22%20rx%3D%2212%22%20fill%3D%22none%22%20stroke%3D%22%23adb5bd%22%20stroke-width%3D%2210%22%2F%3E'
        . '%3Ccircle%20cx%3D%22175%22%20cy%3D%22182%22%20r%3D%2212%22%20fill%3D%22%23adb5bd%22%2F%3E'
        . '%3Cpath%20d%3D%22M150%20245l40-42%2024%2024%2018-16%2023%2034z%22%20fill%3D%22%23adb5bd%22%2F%3E%3C%2Fsvg%3E';

    /**
     * URL تصویر اصلی: تصویر خود محصول، بعد تصویری که ماژول صاحبش می‌دهد (`ProductImages`، مثل جلد دوره)،
     * و آخر تصویر جایگزین محلی.
     */
    public function getMainImageUrlAttribute(): string
    {
        $image = $this->mainImage ?? $this->images->first();

        if ($image) {
            return asset('storage/' . $image->image_path);
        }

        $modulePath = \Modules\Shop\Support\ProductImages::pathFor($this);

        return $modulePath !== null ? asset('storage/' . $modulePath) : self::PLACEHOLDER_IMAGE;
    }

    public function isInStock(): bool
    {
        return $this->stock_status === 'in_stock' && (! $this->manage_stock || $this->stock > 0);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
