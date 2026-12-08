<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use App\Support\SpamGuard;
use Illuminate\Support\Facades\Cache;

/**
 * دو باگ صفحه‌ی منتشرشده که تست برابری کانواس (۲۰۲۶-۱۲-۰۸) پیدا کرد:
 * - ویجت «ورود» `autofocus` داشت ⇒ هر صفحه‌ای که این ویجت را جایی پایین‌تر داشت، بعد از بارگذاری
 *   خودبه‌خود تا آن فرم پایین می‌پرید (روی صفحه‌ی تست ۷۶۵۰px).
 * - honeypot ضد اسپم با `left:-9999px` پنهان می‌شد ⇒ در صفحه‌ی RTL حدود ۱۰هزار پیکسل سرریز افقی.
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

test('login widget does not autofocus (no jump on page load)', function () {
    $html = pbRenderWidget(['id' => 'w_login', 'widget' => 'login', 'content' => []]);

    expect($html)->toContain('name="email"');
    expect(str_contains($html, 'autofocus'))->toBeFalse('ویجت ورود نباید صفحه را به سمت خودش اسکرول کند');
});

test('form honeypot is hidden without a horizontal offset', function () {
    $html = pbRenderWidget(['id' => 'w_form', 'widget' => 'form', 'content' => []]);

    expect($html)->toContain('name="' . SpamGuard::HONEYPOT . '"');
    expect($html)->toContain(SpamGuard::HONEYPOT_STYLE);
    expect(str_contains($html, '-9999px'))->toBeFalse();
    expect(str_contains(view('partials._spam_fields')->render(), '-9999px'))->toBeFalse();
});
