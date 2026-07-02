<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * GET /wp-json/touchvers/v1/products — بخش ۶ اسپک (bulk import pull توسط TouchVitrine).
 * امضا روی رشته "page={n}&per_page={perPage}" چک می‌شود (بدنه‌ای برای GET وجود ندارد).
 */
class Touchvers_REST
{
    public static function init(): void
    {
        add_action('rest_api_init', [__CLASS__, 'register_routes']);
    }

    public static function register_routes(): void
    {
        register_rest_route('touchvers/v1', '/products', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'handle_products'],
            'permission_callback' => [__CLASS__, 'authorize'],
        ]);
    }

    public static function authorize(WP_REST_Request $request): bool
    {
        $site_id  = Touchvers_Settings::site_id();
        $secret   = Touchvers_Settings::secret_key();
        $req_site = $request->get_header('X-Site-Id');
        $sig      = $request->get_header('X-Signature');

        if (!$site_id || !$secret || $req_site !== $site_id) {
            return false;
        }

        [$page, $per_page] = self::pagination($request);
        $signed_string      = "page={$page}&per_page={$per_page}";

        return Touchvers_HMAC::verify($signed_string, $sig, $secret);
    }

    public static function handle_products(WP_REST_Request $request): WP_REST_Response
    {
        [$page, $per_page] = self::pagination($request);

        $items       = self::flattened_catalog();
        $total_pages = (int) max(1, ceil(count($items) / $per_page));
        $offset      = ($page - 1) * $per_page;
        $slice       = array_slice($items, $offset, $per_page);

        return new WP_REST_Response([
            'products'    => $slice,
            'total_pages' => $total_pages,
        ], 200);
    }

    private static function pagination(WP_REST_Request $request): array
    {
        $page     = max(1, (int) $request->get_param('page'));
        $per_page = (int) $request->get_param('per_page');
        $per_page = $per_page > 0 ? $per_page : 50;

        return [$page, $per_page];
    }

    private static function flattened_catalog(): array
    {
        $items = [];

        $product_ids = wc_get_products([
            'status' => 'publish',
            'limit'  => -1,
            'return' => 'ids',
        ]);

        foreach ($product_ids as $id) {
            $product = wc_get_product($id);

            if (!$product) {
                continue;
            }

            $items[] = Touchvers_Product_Payload::build($product, 'upsert');

            if ($product->is_type('variable')) {
                foreach ($product->get_children() as $variation_id) {
                    $variation = wc_get_product($variation_id);

                    if ($variation) {
                        $items[] = Touchvers_Product_Payload::build($variation, 'upsert');
                    }
                }
            }
        }

        return $items;
    }
}
