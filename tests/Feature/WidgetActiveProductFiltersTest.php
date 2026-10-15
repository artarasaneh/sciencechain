<?php

use App\Models\Widget;
use App\Support\WidgetActiveProductFilters;
use App\Support\WidgetCache;
use Modules\Shop\Models\ProductAttribute;
use Modules\Shop\Models\ProductAttributeValue;

/**
 * ابزارک «فیلترهای فعال محصول» (App\Support\WidgetActiveProductFilters) —
 * فقط فیلترهایی که واقعاً روی همین درخواست اعمال شدن، هرکدوم با لینک
 * برداشتن همون فیلتر (RULES.md ۴.۵: بدون فیلتر فعال، فهرست خالی).
 *
 * ماژول Shop در محیط تست «فعال» نیست؛ جدول‌ها رو مستقیم با artisan
 * migrate --path می‌سازیم.
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

/** پارامترهای query یک URL، decodeشده */
function wapfQuery(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

    return $q;
}

test('no active filter means an empty list (Honest Gap)', function () {
    request()->merge(['category' => 'electronics', 'q' => 'phone', 'sort' => 'price-asc']);

    expect(WidgetActiveProductFilters::build())->toBeEmpty();
});

test('price, rating and in-stock filters each get a real label and a removal link', function () {
    request()->merge(['price_min' => '10000', 'price_max' => '50000', 'min_rating' => '4', 'in_stock' => '1', 'category' => 'electronics', 'page' => '3']);

    $items = WidgetActiveProductFilters::build();

    expect($items->pluck('label')->all())->toBe(['حداقل قیمت: 10,000', 'حداکثر قیمت: 50,000', 'امتیاز 4 و بالاتر', 'فقط کالاهای موجود']);

    $minQ = wapfQuery($items[0]['url']);
    expect($minQ)->not->toHaveKey('price_min')
        ->and($minQ)->not->toHaveKey('page')
        ->and($minQ['price_max'])->toBe('50000')
        ->and($minQ['category'])->toBe('electronics');
    expect(wapfQuery($items[2]['url']))->not->toHaveKey('min_rating');
    expect(wapfQuery($items[3]['url']))->not->toHaveKey('in_stock');
});

test('min_rating label is clamped exactly like ShopController::index()', function () {
    request()->merge(['min_rating' => '9']);

    expect(WidgetActiveProductFilters::build()->first()['label'])->toBe('امتیاز 5 و بالاتر');
});

test('each selected attribute value is its own item and removing it keeps the others', function () {
    $color = ProductAttribute::create(['name' => 'رنگ', 'slug' => 'color', 'type' => 'select', 'is_filterable' => true]);
    $red = ProductAttributeValue::create(['attribute_id' => $color->id, 'value' => 'قرمز']);
    $blue = ProductAttributeValue::create(['attribute_id' => $color->id, 'value' => 'آبی']);
    request()->merge(['attr' => [$color->id => [(string) $red->id, (string) $blue->id]]]);

    $items = WidgetActiveProductFilters::build();

    expect($items->pluck('label')->all())->toBe(['رنگ: قرمز', 'رنگ: آبی']);
    expect(wapfQuery($items[0]['url'])['attr'][$color->id])->toBe([(string) $blue->id]);
});

test('removing the last value of the last attribute drops attr entirely', function () {
    $size = ProductAttribute::create(['name' => 'سایز', 'slug' => 'size', 'type' => 'select', 'is_filterable' => true]);
    $l = ProductAttributeValue::create(['attribute_id' => $size->id, 'value' => 'L']);
    request()->merge(['attr' => [$size->id => [(string) $l->id]], 'in_stock' => '1']);

    $q = wapfQuery(WidgetActiveProductFilters::build()->first()['url']);

    expect($q)->not->toHaveKey('attr')->and($q['in_stock'])->toBe('1');
});

test('an unknown or mismatched attribute value id never gets a fake label', function () {
    $color = ProductAttribute::create(['name' => 'رنگ', 'slug' => 'color', 'type' => 'select', 'is_filterable' => true]);
    $red = ProductAttributeValue::create(['attribute_id' => $color->id, 'value' => 'قرمز']);
    request()->merge(['attr' => [$color->id => ['99999'], ($color->id + 50) => [(string) $red->id]]]);

    expect(WidgetActiveProductFilters::build())->toBeEmpty();
});

test('the widget renders nothing without active filters and real links with them', function () {
    $widget = Widget::create(['title' => 'فیلترهای فعال', 'type' => 'product-active-filters', 'content' => null, 'is_active' => true]);

    expect(trim(view('widgets.types.product-active-filters', ['widget' => $widget])->render()))->toBe('');

    request()->merge(['price_min' => '1000']);
    $html = view('widgets.types.product-active-filters', ['widget' => $widget])->render();

    expect($html)->toContain('data-widget-type="product-active-filters"')
        ->and($html)->toContain('فیلترهای فعال')
        ->and($html)->toContain('حداقل قیمت: 1,000');
});

test('the widget is never served from the widget cache', function () {
    $widget = Widget::create(['title' => 'x', 'type' => 'product-active-filters', 'content' => null, 'is_active' => true]);

    expect(WidgetCache::isDynamic($widget))->toBeTrue();
});

test('removing the last value of an attribute also drops its attr_query', function () {
    $size = ProductAttribute::create(['name' => 'سایز', 'slug' => 'size', 'type' => 'select', 'is_filterable' => true]);
    $l = ProductAttributeValue::create(['attribute_id' => $size->id, 'value' => 'L']);
    request()->merge(['attr' => [$size->id => [(string) $l->id]], 'attr_query' => [$size->id => 'and']]);

    $q = wapfQuery(WidgetActiveProductFilters::build()->first()['url']);

    expect($q)->not->toHaveKey('attr')->and($q)->not->toHaveKey('attr_query');
});
