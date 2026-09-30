<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * برند محصول (نام، لوگو، توضیح).
 *
 * @property int         $id
 * @property string      $name
 * @property string      $slug
 * @property string|null $logo
 * @property string|null $description
 * @property bool        $is_active
 * @property int         $order_column
 */
class Brand extends Model
{
    protected $fillable = ['name', 'slug', 'logo', 'description', 'is_active', 'order_column'];

    protected $casts = ['is_active' => 'boolean', 'order_column' => 'integer'];

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** آدرس لوگو (یا null) */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/' . $this->logo) : null;
    }
}
