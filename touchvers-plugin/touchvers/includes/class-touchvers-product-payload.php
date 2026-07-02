<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ساخت payload محصول مطابق schema بخش ۵.۲ اسپک (همان schema که TouchVitrine انتظار دارد).
 */
class Touchvers_Product_Payload
{
    public static function build(WC_Product $product, string $action = 'upsert'): array
    {
        $is_variation = $product->is_type('variation');
        $parent_id    = $is_variation ? $product->get_parent_id() : null;

        $category_raw = null;
        if (!$is_variation) {
            $terms = get_the_terms($product->get_id(), 'product_cat');
            if ($terms && !is_wp_error($terms) && !empty($terms)) {
                $category_raw = implode(', ', wp_list_pluck($terms, 'name'));
            }
        }

        $attributes = null;
        if ($is_variation) {
            $raw = $product->get_variation_attributes();
            if (!empty($raw)) {
                $attributes = [];
                foreach ($raw as $key => $value) {
                    $clean               = preg_replace('/^attribute_/', '', (string) $key);
                    $attributes[$clean] = $value;
                }
            }
        }

        $image_id  = $product->get_image_id();
        $image_url = $image_id ? wp_get_attachment_url($image_id) : null;

        return [
            'external_product_id' => $product->get_id(),
            'external_parent_id'  => $parent_id,
            'title'               => $product->get_name(),
            'description'         => $product->get_description() ?: null,
            'price'               => (float) ($product->get_price() ?: 0),
            'stock_quantity'      => $product->get_stock_quantity(),
            'stock_status'        => $product->get_stock_status(),
            'sku'                 => $product->get_sku() ?: null,
            'barcode_gtin'        => get_post_meta($product->get_id(), '_global_unique_id', true) ?: null,
            'image_url'           => $image_url ?: null,
            'product_url'         => get_permalink($is_variation ? $parent_id : $product->get_id()),
            'category_raw'        => $category_raw,
            'attributes'          => $attributes,
            'is_variation'        => $is_variation,
            'action'              => $action,
        ];
    }
}
