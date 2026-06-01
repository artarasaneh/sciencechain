<?php

namespace Modules\Shop\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title'             => ['required', 'string', 'max:255'],
            'slug'              => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description'       => ['nullable', 'string'],
            'price'             => ['required', 'integer', 'min:0'],
            'compare_price'     => ['nullable', 'integer', 'min:0'],
            'cost_price'        => ['nullable', 'integer', 'min:0'],
            'sku'               => ['nullable', 'string', 'max:100', 'unique:products,sku'],
            'barcode'           => ['nullable', 'string', 'max:100'],
            'stock'             => ['required', 'integer', 'min:0'],
            'manage_stock'      => ['boolean'],
            'stock_status'      => ['required', 'in:in_stock,out_of_stock,on_backorder'],
            'weight'            => ['nullable', 'numeric', 'min:0'],
            'is_featured'       => ['boolean'],
            'is_downloadable'   => ['boolean'],
            'status'            => ['required', 'in:draft,published,archived'],
            'published_at'      => ['nullable', 'date'],
            'category_ids'      => ['nullable', 'array'],
            'category_ids.*'    => ['exists:product_categories,id'],
            'tag_names'         => ['nullable', 'array'],
            'tag_names.*'       => ['string', 'max:50'],
            'images'            => ['nullable', 'array'],
            'images.*'          => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'meta.meta_title'   => ['nullable', 'string', 'max:60'],
            'meta.meta_description' => ['nullable', 'string', 'max:160'],
            'variations'            => ['nullable', 'array'],
            'variations.*.price'    => ['required_with:variations', 'integer', 'min:0'],
            'variations.*.stock'    => ['required_with:variations', 'integer', 'min:0'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title'          => 'عنوان',
            'price'          => 'قیمت',
            'stock'          => 'موجودی',
            'stock_status'   => 'وضعیت موجودی',
            'status'         => 'وضعیت',
            'sku'            => 'کد محصول',
            'images.*'       => 'تصویر',
        ];
    }
}
