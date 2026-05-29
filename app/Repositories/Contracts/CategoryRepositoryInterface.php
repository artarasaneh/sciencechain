<?php

namespace App\Repositories\Contracts;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

interface CategoryRepositoryInterface
{
    /**
     * تمام دسته‌بندی‌ها (بدون فیلتر)
     *
     * @return Collection<int, Category>
     */
    public function getAll(): Collection;

    /**
     * فقط دسته‌بندی‌های فعال
     *
     * @return Collection<int, Category>
     */
    public function getActive(): Collection;

    /**
     * یافتن دسته‌بندی بر اساس ID؛ در صورت نبود null برمی‌گرداند
     */
    public function findById(int $id): ?Category;

    /**
     * یافتن دسته‌بندی بر اساس slug؛ در صورت نبود null برمی‌گرداند
     */
    public function findBySlug(string $slug): ?Category;

    /**
     * ساخت دسته‌بندی جدید
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Category;

    /**
     * به‌روزرسانی دسته‌بندی موجود
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Category;

    /**
     * حذف (soft delete) دسته‌بندی
     */
    public function delete(int $id): bool;

    /**
     * دسته‌بندی‌ها به صورت درختی (ریشه‌ها با فرزندانشان nested)
     *
     * @return Collection<int, Category>
     */
    public function getTree(): Collection;

    /**
     * دسته‌بندی‌ها به همراه تعداد پست‌های منتشرشده هر کدام
     *
     * @return Collection<int, Category>
     */
    public function getWithPostCount(): Collection;
}
