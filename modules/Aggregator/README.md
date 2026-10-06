# Aggregator Module (TouchVitrine ↔ TouchVers)

This module lets external WooCommerce store owners connect their shop to
TouchVitrine (this Laravel app) via a WordPress plugin called **TouchVers**,
and syncs their product catalog in for admin review.

**TouchVers itself is built and maintained separately** (its own WordPress
plugin repository). This document is the authoritative API contract that
TouchVers must implement — nothing in this section is implemented in this
Laravel codebase.

## Authentication scheme (all endpoints below)

Every request from TouchVers to TouchVitrine, and every request from
TouchVitrine to TouchVers, is authenticated the same way:

- `X-Site-Id` — the public `site_id` issued when the seller introduced their
  site in the TouchVitrine dashboard.
- `X-Signature` — `hex(HMAC-SHA256(signed_string, secret_key))`, where
  `secret_key` is the raw secret shown once in the TouchVitrine dashboard.
- `X-Plugin-Version` — TouchVers' own version string (e.g. `1.4.2`).

**What gets signed (`signed_string`):**
- For requests **with a JSON body** (handshake, incremental sync): the exact
  raw request body bytes, unmodified. Whitespace/key-order matters — sign
  exactly what you send, byte for byte.
- For requests **with no body** (the bulk-import GET pull below): the literal
  query string `page={n}&per_page={perPage}`, e.g. `page=2&per_page=50`.

On any auth failure, TouchVitrine always returns a generic `401` — it will
never tell you whether the `site_id` or the `signature` was the problem.

## 1. Handshake — called once, on save of plugin settings

```
POST https://<touchvitrine-host>/api/v1/aggregator/handshake
Headers: X-Site-Id, X-Signature, X-Plugin-Version
Body: { "site_url": "https://sellers-shop.com", "wc_version": "8.9.0", "wp_version": "6.5" }
```

- `200` on success — TouchVitrine's site status moves to
  `connected_pending_review` and it queues a bulk-import pull (see below) on
  its own. TouchVers does not need to do anything further to trigger the
  bulk import.
- `401` on any signature/site_id problem.

## 2. Incremental sync (push) — called on any product/price/stock/variation change

```
POST https://<touchvitrine-host>/api/v1/aggregator/sync/products
Headers: X-Site-Id, X-Signature, X-Plugin-Version
Body: a JSON array — batch multiple changes in one call if you have them.
```

Each array item:

```json
{
  "external_product_id": 123,
  "external_parent_id": null,
  "title": "Product name",
  "description": "optional",
  "price": 149.99,
  "stock_quantity": 12,
  "stock_status": "instock",
  "sku": "SKU-123",
  "barcode_gtin": null,
  "image_url": "https://sellers-shop.com/wp-content/uploads/x.jpg",
  "product_url": "https://sellers-shop.com/product/x",
  "category_raw": "Electronics > Phones",
  "attributes": { "color": "red", "size": "M" },
  "is_variation": false,
  "action": "upsert"
}
```

- `action: "upsert"` requires `title`, `price`, `stock_status`, `product_url`.
- `action: "delete"` only needs `external_product_id` and `action` — everything
  else is ignored.
- Variable products: send the parent as one item (`is_variation: false`,
  `external_parent_id: null`) and each variation as a separate item
  (`is_variation: true`, `external_parent_id` = the parent's
  `external_product_id`).
- Rate limit: **60 requests/minute per `site_id`** by default (configurable in
  `modules/Aggregator/Config/config.php` → `sync_rate_limit_per_minute`).
  Exceeding it returns `429` with a JSON body — retry after backing off.
- Recommended: maintain a local retry queue (custom table or WP Cron) so that
  if TouchVitrine is briefly unreachable, changes are retried rather than lost.

## 3. Bulk import (pull) — TouchVitrine calls YOU, once, after handshake

TouchVers must expose this endpoint. TouchVitrine calls it automatically
(queued job, not synchronous) right after a successful handshake, paging
through the full catalog in batches of 50.

```
GET https://<sellers-wordpress-site>/wp-json/touchvers/v1/products?page={n}&per_page=50
Headers TouchVitrine will send: X-Site-Id, X-Signature (signed as described above), X-Plugin-Version is not sent on this direction
```

Response body (exact shape expected — note this is an **object**, not a bare array):

```json
{
  "products": [ /* array of the same product-object schema as section 2, each with "action": "upsert" */ ],
  "total_pages": 3
}
```

TouchVitrine keeps requesting `page=1,2,3...` until `page > total_pages`.

## TouchVers is expected to

- Store `site_id` + `secret_key` locally (WordPress `options` table) after the
  seller enters them in plugin settings.
- Call the handshake endpoint on save of settings.
- Hook into `woocommerce_update_product`, stock-change, and product-deletion
  hooks to `POST` incremental changes to section 2's endpoint.
- Implement the bulk-import GET endpoint in section 3 for the initial pull.
- Maintain a local retry queue for incremental push failures.
- Send `X-Plugin-Version` with every request it makes to TouchVitrine.
- If the seller regenerates their secret key in the TouchVitrine dashboard,
  the **old key stops working immediately** (no grace period) — TouchVers
  should surface a clear "reconnect" error state in its own admin UI when it
  gets a 401 after previously working.

## Explicitly out of scope for this phase (see PROGRESS.md for the full list)

No cross-seller product matching, no image re-hosting (image URLs are
hotlinked as-is), no non-WordPress connection method, no public storefront
pages for aggregated products.
