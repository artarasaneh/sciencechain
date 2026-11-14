<?php

use App\Models\CookieConsentLog;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;

/**
 * «عمومی ‹ پیغام کوکی» — رضایت کوکی GDPR (App\Support\CookieConsent) — ۲۰۲۶-۱۰-۱۵.
 */

function ccAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

/** پیکربندی window.BSC_COOKIE از HTML صفحه. */
function ccConfig(string $html): array
{
    preg_match('/window\.BSC_COOKIE = (\{.*?\});\n/', $html, $m);

    return json_decode($m[1] ?? 'null', true) ?? [];
}

$ccBase = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];

test('the old developer note and the informational-only «متوجه شدم» are gone; default is disabled', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();
    $cfg = ccConfig($html);
    expect($cfg['position'])->toBe('disabled')
        ->and($cfg['days'])->toBe(182)
        ->and($cfg['categories'])->toBe(['analytics', 'marketing', 'functional'])
        ->and($html)->not->toContain('متوجه شدم');
    expect(file_get_contents(resource_path('views/admin/themes/bootstrap-customizer/cookie-notice.blade.php')))->not->toContain('pbcCookieNoticeNote');
});

test('publishing stores every field; an emptied text falls back to its default; days are capped at 13 months', function () use ($ccBase) {
    ccAdmin($this);
    $policy = Page::create(['title' => 'سیاست کوکی', 'slug' => 'cookie-policy', 'content' => '<p>x</p>', 'status' => 'published']);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $this->postJson($url, $ccBase + [
        'cookie_notice_position' => 'bottom-bar', 'cookie_days' => 30, 'cookie_version' => 2, 'cookie_fab' => false,
        'cookie_policy_page' => 'page:' . $policy->id, 'cookie_title' => 'کوکی‌ها', 'cookie_accept_text' => 'قبول',
    ])->assertOk();
    $cfg = ccConfig($this->get('/')->getContent());
    expect($cfg)->toMatchArray(['position' => 'bottom-bar', 'days' => 30, 'version' => 2, 'fab' => false, 'title' => 'کوکی‌ها', 'accept_text' => 'قبول'])
        ->and($cfg['policy_url'])->toEndWith('/cookie-policy');

    $this->postJson($url, $ccBase + ['cookie_title' => '', 'cookie_policy_page' => ''])->assertOk();
    $cfg = ccConfig($this->get('/')->getContent());
    expect($cfg['title'])->toBe('ما از کوکی استفاده می‌کنیم')->and($cfg['policy_url'])->toBe('');

    $this->postJson($url, $ccBase + ['cookie_days' => 999])->assertStatus(422);
    $this->postJson($url, $ccBase + ['cookie_notice_position' => 'middle'])->assertStatus(422);
});

test('a consent choice is logged anonymously (hashed IP, never the raw IP)', function () {
    $this->postJson('/cookie-consent', ['consent_id' => 'abc12345-test', 'categories' => ['analytics'], 'action' => 'save'], ['REMOTE_ADDR' => '203.0.113.9'])->assertOk();
    $log = CookieConsentLog::first();
    expect($log->categories)->toBe(['analytics'])->and($log->action)->toBe('save')
        ->and($log->ip_hash)->toHaveLength(64)->not->toContain('203.0.113.9');

    $this->postJson('/cookie-consent', ['consent_id' => 'abc12345-test', 'categories' => [], 'action' => 'reject'])->assertOk();
    $this->postJson('/cookie-consent', ['consent_id' => 'abc12345-test', 'categories' => ['spyware'], 'action' => 'save'])->assertStatus(422);
    $this->postJson('/cookie-consent', ['consent_id' => '<x>', 'categories' => [], 'action' => 'accept'])->assertStatus(422);
    expect(CookieConsentLog::count())->toBe(2);
});

test('Google Analytics from /admin/settings is rendered blocked under «analytics»', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('google_analytics_id', 'G-TEST1234');
    $html = $this->get('/')->getContent();

    // ۲۰۲۶-۱۱-۱۴ (بهینه‌سازی PageSpeed): gtag دیگر با `data-src` به موتور رضایت
    // سپرده نمی‌شود؛ خودِ اسکریپتِ برچسب‌دار بعد از رضایت اجرا می‌شود و دانلود
    // کتابخانه (۵۴۲KB) را تا اولین تعامل/بی‌کاری عقب می‌اندازد. دو چیزی که این
    // تست واقعاً محافظت می‌کند بی‌تغییر مانده: (۱) کد داخل دسته‌ی «analytics»
    // مسدود است، (۲) هیچ تگ <script src> مستقیمی به گوگل در HTML نیست.
    expect($html)->toContain('<script type="text/plain" data-cookie-category="analytics">')
        ->toContain("var ID = \"G-TEST1234\";")
        ->not->toContain('<script src="https://www.googletagmanager.com')
        ->not->toContain('<script async src="https://www.googletagmanager.com');

    Setting::set('google_analytics_id', '"><script>alert(1)</script>');
    expect($this->get('/')->getContent())
        ->not->toContain('googletagmanager.com/gtag/js?id=')
        ->not->toContain('alert(1)');
});

test('the admin consent report and its CSV export work', function () {
    ccAdmin($this);
    CookieConsentLog::create(['consent_id' => 'row-1-test', 'categories' => ['marketing'], 'action' => 'save', 'version' => 1, 'ip_hash' => str_repeat('a', 64)]);
    $this->get('/admin/cookie-consents')->assertOk()->assertSee('row-1-test')->assertSee('بازاریابی');
    $csv = $this->get('/admin/cookie-consents/export')->assertOk()->streamedContent();
    expect($csv)->toContain('row-1-test')->toContain('marketing');
});
