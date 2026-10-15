<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Models\Widget;
use App\Support\WidgetCache;

/**
 * «Cache Widgets» (App\Support\WidgetCache) — کش HTML واحدهای ابزارک.
 */

function wcWidget(string $type = 'html', string $content = '<p>x</p>'): Widget
{
    return Widget::create(['title' => 'wc', 'type' => $type, 'content' => $content, 'is_active' => true]);
}

/** رندر شمارنده‌دار: چند بار واقعاً رندر شد؟ */
function wcRender(string $unit, $widgets, int &$calls): string
{
    return WidgetCache::render($unit, collect($widgets), function () use (&$calls) {
        $calls++;

        return 'HTML#' . $calls;
    });
}

test('switch off means every request renders live', function () {
    $w = wcWidget(); $calls = 0;
    wcRender('u', [$w], $calls); wcRender('u', [$w], $calls);
    expect($calls)->toBe(2);
});

test('switch on serves the cached html until a widget changes', function () {
    Setting::set('bootstrap_theme_speed_cache_widgets_enabled', '1');
    $w = wcWidget(); $calls = 0;

    expect(wcRender('u', [$w], $calls))->toBe('HTML#1')
        ->and(wcRender('u', [$w], $calls))->toBe('HTML#1');

    $this->travel(2)->seconds();
    $w->update(['content' => '<p>y</p>']); // updated_at ⇒ اثرانگشت جدید
    expect(wcRender('u', [$w->fresh()], $calls))->toBe('HTML#2');

    $w2 = wcWidget(); // افزودن ابزارک به همون واحد
    expect(wcRender('u', [$w->fresh(), $w2], $calls))->toBe('HTML#3')
        ->and(wcRender('u', [$w2, $w->fresh()], $calls))->toBe('HTML#4'); // ترتیب جدید
});

test('saving a post (external widget content) invalidates every cached unit', function () {
    Setting::set('bootstrap_theme_speed_cache_widgets_enabled', '1');
    $w = wcWidget(); $calls = 0;
    wcRender('u', [$w], $calls);
    Post::create(['user_id' => User::factory()->create()->id, 'title' => 'p', 'slug' => 'wc-p', 'content' => 'c', 'status' => 'published', 'published_at' => now()]);
    wcRender('u', [$w], $calls);
    expect($calls)->toBe(2);
});

test('per-request widgets are never cached', function () {
    Setting::set('bootstrap_theme_speed_cache_widgets_enabled', '1');
    $calls = 0;
    $login = wcWidget('login-register', '{}');
    wcRender('a', [wcWidget(), $login], $calls); wcRender('a', [wcWidget(), $login], $calls);
    expect($calls)->toBe(2);

    $rand = wcWidget('posts-list', json_encode(['orderBy' => 'rand']));
    $calls = 0; wcRender('b', [$rand], $calls); wcRender('b', [$rand], $calls);
    expect($calls)->toBe(2)
        ->and(WidgetCache::isDynamic(wcWidget('posts-list', json_encode(['orderBy' => 'date']))))->toBeFalse();
});

test('session/request dependent widget types are never cached', function () {
    foreach (['cart', 'recently-viewed', 'calendar', 'product_categories', 'product-rating-filter', 'product-price-filter'] as $type) {
        expect(WidgetCache::isDynamic(wcWidget($type, '{}')))->toBeTrue();
    }
    expect(WidgetCache::isDynamic(wcWidget('html')))->toBeFalse();
});

test('a cached unit keeps its @once scripts even when the page already printed them', function () {
    Setting::set('bootstrap_theme_speed_cache_widgets_enabled', '1');
    $factory = app('view');
    $factory->markAsRenderedOnce('some-script');
    $html = WidgetCache::render('o', collect([wcWidget()]), fn () => $factory->hasRenderedOnce('some-script') ? 'NO-SCRIPT' : 'WITH-SCRIPT');
    expect($html)->toBe('WITH-SCRIPT')->and($factory->hasRenderedOnce('some-script'))->toBeTrue();
});

test('saving a shop product or review (external widget content) invalidates every cached unit', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    Setting::set('bootstrap_theme_speed_cache_widgets_enabled', '1');
    $w = wcWidget(); $calls = 0;
    wcRender('u', [$w], $calls);
    \Modules\Shop\Models\Product::create(['title' => 'x', 'slug' => 'wc-' . uniqid(), 'price' => 1, 'status' => 'published', 'published_at' => now()]);
    wcRender('u', [$w], $calls);
    expect($calls)->toBe(2);
});
