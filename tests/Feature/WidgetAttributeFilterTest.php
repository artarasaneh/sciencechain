<?php

use App\Models\Widget;
use App\Support\WidgetAttributeFilter;
use App\Support\WidgetCache;
use Illuminate\Http\Request;
use Modules\Shop\Http\Controllers\Front\ShopController;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductAttribute;
use Modules\Shop\Models\ProductAttributeProduct;
use Modules\Shop\Models\ProductAttributeValue;

/**
 * ابزارک «فیلتر کردن محصولات بر اساس صفت» (App\Support\WidgetAttributeFilter)
 * + حالت «و» ِ ?attr_query[id]=and در ShopController::index().
 *
 * ماژول Shop در محیط تست «فعال» نیست؛ جدول‌ها رو مستقیم با artisan migrate --path
 * می‌سازیم و کنترلر رو مستقیم صدا می‌زنیم (همون الگوی ShopPriceFilterTest).
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    \Illuminate\Support\Facades\View::addNamespace('shop', base_path('modules/Shop/Resources/views'));

    $this->color = ProductAttribute::create(['name' => 'رنگ', 'slug' => 'color', 'type' => 'select', 'is_filterable' => true]);
    $this->red = ProductAttributeValue::create(['attribute_id' => $this->color->id, 'value' => 'قرمز']);
    $this->blue = ProductAttributeValue::create(['attribute_id' => $this->color->id, 'value' => 'آبی']);
    $this->green = ProductAttributeValue::create(['attribute_id' => $this->color->id, 'value' => 'سبز']);
});

function wafProduct(string $title, array $valueIds, int $attributeId, array $attrs = []): Product
{
    $p = Product::create(array_merge(['title' => $title, 'slug' => 'waf-' . uniqid(), 'price' => 1000, 'status' => 'published', 'published_at' => now()], $attrs));
    ProductAttributeProduct::create(['product_id' => $p->id, 'attribute_id' => $attributeId, 'value_ids' => $valueIds]);

    return $p;
}

function wafQuery(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

    return $q;
}

function wafTitles(array $query): array
{
    $response = (new ShopController())->index(Request::create('/shop', 'GET', $query));

    return collect($response->getData()['products']->items())->pluck('title')->sort()->values()->all();
}

test('missing attribute means null (Honest Gap)', function () {
    expect(WidgetAttributeFilter::build(['attribute' => 99999]))->toBeNull();
});

test('only values with published products are listed, with real counts', function () {
    wafProduct('الف', [$this->red->id, $this->blue->id], $this->color->id);
    wafProduct('ب', [$this->red->id], $this->color->id);
    wafProduct('پیش‌نویس', [$this->green->id], $this->color->id, ['status' => 'draft', 'published_at' => null]);

    $af = WidgetAttributeFilter::build(['attribute' => $this->color->id]);

    expect($af['name'])->toBe('رنگ')
        ->and(collect($af['items'])->map(fn ($i) => [$i['label'], $i['count']])->all())->toBe([['قرمز', 2], ['آبی', 1]]);
});

test('list mode with AND adds the value plus attr_query=and, keeping other params', function () {
    wafProduct('الف', [$this->red->id, $this->blue->id], $this->color->id);
    request()->merge(['attr' => [$this->color->id => [(string) $this->red->id]], 'price_min' => '10', 'page' => '2']);

    $af = WidgetAttributeFilter::build(['attribute' => $this->color->id, 'queryType' => 'and']);
    $blue = collect($af['items'])->firstWhere('label', 'آبی');
    $q = wafQuery($blue['url']);

    expect($q['attr'][$this->color->id])->toBe([(string) $this->red->id, (string) $this->blue->id])
        ->and($q['attr_query'][$this->color->id])->toBe('and')
        ->and($q['price_min'])->toBe('10')
        ->and($q)->not->toHaveKey('page');
});

test('clicking an active value removes it; OR mode never adds attr_query', function () {
    wafProduct('الف', [$this->red->id], $this->color->id);
    request()->merge(['attr' => [$this->color->id => [(string) $this->red->id]]]);

    $af = WidgetAttributeFilter::build(['attribute' => $this->color->id, 'queryType' => 'or']);
    $red = collect($af['items'])->firstWhere('label', 'قرمز');

    expect($red['active'])->toBeTrue()
        ->and(wafQuery($red['url']))->not->toHaveKey('attr')
        ->and(wafQuery($red['url']))->not->toHaveKey('attr_query');
});

test('dropdown mode selects exactly one value', function () {
    wafProduct('الف', [$this->red->id, $this->blue->id], $this->color->id);
    request()->merge(['attr' => [$this->color->id => [(string) $this->red->id]]]);

    $af = WidgetAttributeFilter::build(['attribute' => $this->color->id, 'display' => 'dropdown']);
    $blue = collect($af['items'])->firstWhere('label', 'آبی');

    expect(wafQuery($blue['url'])['attr'][$this->color->id])->toBe([(string) $this->blue->id])
        ->and(wafQuery($af['anyUrl']))->not->toHaveKey('attr');
});

test('controller: OR (default) matches any selected value, AND matches all', function () {
    wafProduct('هر دو', [$this->red->id, $this->blue->id], $this->color->id);
    wafProduct('فقط قرمز', [$this->red->id], $this->color->id);
    $attr = ['attr' => [$this->color->id => [$this->red->id, $this->blue->id]]];

    expect(wafTitles($attr))->toBe(['فقط قرمز', 'هر دو'])
        ->and(wafTitles($attr + ['attr_query' => [$this->color->id => 'and']]))->toBe(['هر دو']);
});

test('the widget renders list links, a native select in dropdown mode, and is never cached', function () {
    wafProduct('الف', [$this->red->id], $this->color->id);
    $widget = Widget::create(['title' => 'فیلتر رنگ', 'type' => 'product-attribute-filter', 'is_active' => true,
        'content' => json_encode(['attribute' => $this->color->id, 'display' => 'list', 'queryType' => 'and'])]);

    $html = view('widgets.types.product-attribute-filter', ['widget' => $widget])->render();
    expect($html)->toContain('footer-links__list')->and($html)->toContain('قرمز (1)');

    $widget->content = json_encode(['attribute' => $this->color->id, 'display' => 'dropdown']);
    $html = view('widgets.types.product-attribute-filter', ['widget' => $widget])->render();
    expect($html)->toContain('<select')->and($html)->toContain('هر رنگ')
        ->and(WidgetCache::isDynamic($widget))->toBeTrue();
});
