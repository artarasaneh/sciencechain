<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * 🐛 رندر هر نوع ویجت با `content` خالی — ۲۰۲۶-۱۱-۱۶.
 *
 * ── چرا این تست وجود دارد ───────────────────────────────────────────────────
 * قانون ۴.۳ `RULES.md`: این پروژه warning های PHP را به exception تبدیل می‌کند،
 * پس `$content['x'] ?: $fallback` روی کلیدی که **اصلاً وجود ندارد** یک
 * Undefined-array-key واقعی می‌دهد که روی سایت زنده ۵۰۰ می‌شود. (`?:` فقط
 * null/خالی را می‌گیرد، نبودِ کلید را نه — برای آن `??` لازم است.)
 *
 * این دقیقاً همان کلاس باگی است که تاریخچه‌ی پروژه می‌گوید چند بار تکرار شده
 * (رندرر Grid، رندرر Typography) و این بار در ویجت «فرم» (`nextBtnBgColor`،
 * `nextBtnTextColor`) و «جدول قیمت» (`titleTag`) دیده شد.
 *
 * داده‌ی قدیمیِ ذخیره‌شده با اضافه شدن فیلد تازه به ویجت، آن کلید را **ندارد** —
 * پس «ویجتی که با نسخه‌ی قبل ساخته شده» همین حالت `content` ناقص است، نه یک
 * سناریوی مصنوعی.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    view('artmentor::partials._render_functions')->render();
});

/**
 * فهرست نوع ویجت‌ها از خودِ رندرر خوانده می‌شود، نه یک لیست دستی — تا ویجت
 * تازه‌ای که بعداً اضافه شود خودکار پوشش بگیرد.
 *
 * @return list<string>
 */
function amWidgetTypes(): array
{
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));
    preg_match_all("/case '([a-z0-9_-]+)':/", (string) $src, $m);

    // این‌ها مقدارِ دراپ‌داون «بازه‌ی زمانی»اند، نه نوع ویجت
    $notWidgets = ['all', 'custom', 'last-day', 'last-week', 'last-month', 'last-3-months', 'last-year'];

    // ویجت‌های وابسته به ماژول Shop بدون جدول‌های آن ماژول خطای SQL می‌دهند — که
    // ربطی به این باگ ندارد. روی DB تست ماژول Shop نصب نیست، پس کنار می‌روند.
    if (! module_active('shop')) {
        $notWidgets = array_merge($notWidgets, [
            'products', 'products-grid', 'products-pro', 'product-categories',
            'add-to-cart', 'cart-menu', 'shop-pages', 'price', 'star-rating',
        ]);
    }

    return array_values(array_diff(array_unique($m[1]), $notWidgets));
}

test('the renderer exposes a meaningful list of widget types', function () {
    expect(count(amWidgetTypes()))->toBeGreaterThan(50);
});

test('every widget type renders with empty content without a single PHP warning', function () {
    $problems = [];

    foreach (amWidgetTypes() as $type) {
        $seen = [];
        set_error_handler(function (int $no, string $msg) use (&$seen) {
            $seen[] = $msg;

            return true;
        });

        try {
            pbRenderWidget([
                'id' => 'w_' . $type, 'type' => 'widget', 'widget' => $type,
                'content' => [], 'style' => [], 'advanced' => [],
            ]);
        } catch (\Throwable $e) {
            $seen[] = 'THROW: ' . $e->getMessage();
        } finally {
            restore_error_handler();
        }

        if ($seen !== []) {
            $problems[$type] = array_values(array_unique($seen));
        }
    }

    expect($problems)->toBe([], 'ویجت‌های زیر با content خالی warning/exception دادند: ' . json_encode($problems, JSON_UNESCAPED_UNICODE));
});

test('the two reported fields no longer throw and fall back to their defaults', function () {
    $html = pbRenderWidget([
        'id' => 'w_form', 'type' => 'widget', 'widget' => 'form', 'content' => [], 'style' => [], 'advanced' => [],
    ]);

    // nextBtnBgColor/nextBtnTextColor نبودند ⇒ باید به submitBg/submitColor و بعد به پیش‌فرض برند برسد
    expect($html)->toContain('#1967d2')->toContain('<button type="submit"');
});

test('price-table falls back to h3 when titleTag is missing', function () {
    $html = pbRenderWidget([
        'id' => 'w_pt', 'type' => 'widget', 'widget' => 'price-table', 'content' => [], 'style' => [], 'advanced' => [],
    ]);

    expect($html)->toContain('<h3');
});
