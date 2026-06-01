<?php

namespace Modules\Shop\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'title'             => $this->title,
            'slug'              => $this->slug,
            'short_description' => $this->short_description,
            'price'             => $this->price,
            'formatted_price'   => $this->formatted_price,
            'compare_price'     => $this->compare_price,
            'discount_percent'  => $this->discount_percent,
            'sku'               => $this->sku,
            'stock_status'      => $this->stock_status,
            'stock'             => $this->stock,
            'is_featured'       => $this->is_featured,
            'status'            => $this->status,
            'main_image_url'    => $this->main_image_url,
            'categories'        => $this->whenLoaded('categories', fn () =>
                $this->categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])
            ),
            'tags'              => $this->whenLoaded('tags', fn () =>
                $this->tags->pluck('name')
            ),
            'images'            => $this->whenLoaded('images', fn () =>
                $this->images->map(fn ($img) => ['id' => $img->id, 'url' => $img->url, 'is_main' => $img->is_main])
            ),
            'variations'        => $this->whenLoaded('variations', fn () =>
                $this->variations->map(fn ($v) => [
                    'id'         => $v->id,
                    'sku'        => $v->sku,
                    'price'      => $v->price,
                    'stock'      => $v->stock,
                    'attributes' => $v->attributes,
                    'is_default' => $v->is_default,
                ])
            ),
            'published_at'      => $this->published_at?->toISOString(),
            'created_at'        => $this->created_at->toISOString(),
        ];
    }
}
