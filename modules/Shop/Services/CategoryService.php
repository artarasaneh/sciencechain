<?php

namespace Modules\Shop\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Modules\Shop\Models\ProductCategory;

class CategoryService
{
    /**
     * ساخت دسته‌بندی جدید
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ProductCategory
    {
        $data['slug'] = $this->generateSlug($data['name'], $data['slug'] ?? null);

        return ProductCategory::create($data);
    }

    /**
     * به‌روزرسانی دسته‌بندی
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ProductCategory $category, array $data): ProductCategory
    {
        if (isset($data['slug']) && $data['slug'] !== $category->slug) {
            $data['slug'] = $this->generateSlug($data['name'], $data['slug'], $category->id);
        }

        $category->update($data);

        return $category->fresh();
    }

    /**
     * حذف دسته‌بندی — فرزندان به root منتقل می‌شوند
     */
    public function delete(ProductCategory $category): void
    {
        // فرزندان مستقیم به والد فعلی منتقل می‌شوند
        ProductCategory::where('parent_id', $category->id)
            ->update(['parent_id' => $category->parent_id]);

        $category->delete();
    }

    /**
     * درخت دسته‌بندی‌ها به صورت nested
     *
     * @return Collection<int, ProductCategory>
     */
    public function getTree(): Collection
    {
        return ProductCategory::tree();
    }

    /**
     * لیست مسطح برای dropdown با نمایش سلسله‌مراتب
     *
     * @return array<int, string>
     */
    public function getFlatTree(?int $excludeId = null): array
    {
        $flat = ProductCategory::flatTree();

        if ($excludeId) {
            unset($flat[$excludeId]);
        }

        return $flat;
    }

    /**
     * ساخت slug یکتا
     */
    private function generateSlug(string $name, ?string $slug = null, ?int $ignoreId = null): string
    {
        $base  = $slug ? Str::slug($slug) : Str::slug($name);
        $final = $base;
        $i     = 1;

        while (
            ProductCategory::where('slug', $final)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $final = "{$base}-{$i}";
            $i++;
        }

        return $final;
    }
}
