<?php

use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\BuilderRuntime;

/**
 * ۲۰۲۶-۱۱-۱۰ — کاهش حجم HTML هر صفحه (سایت‌هایی که سربرگ/پاورقی‌شان الگوی آرت‌منتوری است):
 * ۱) کد/CSS ثابت runtime آرت‌منتور به فایل‌های استاتیک public/js|css/artmentor (کش مرورگر، ?v=filemtime)
 * ۲) فلای‌اوت دسکتاپ «منوی ناوبری»: رشته‌های style تکراری ⇒ کلاس pb-nm-sN + یک قانون؛ handler هاور ⇒ یک اسکریپت
 * ۳) سربرگ پیش‌فرض پنهان + #bsMobileMenu وقتی الگو همه‌ی اندازه‌ها را می‌پوشاند (مثل پاورقی) — فقط برای بازدیدکننده.
 */

beforeEach(function () {
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    view('artmentor::partials._render_functions')->render();
});

test('the ArtMentor runtime is referenced as versioned static files, not inlined', function () {
    $html = BuilderRuntime::full();

    foreach (['css/artmentor/runtime.css', 'css/artmentor/effects.css', 'js/artmentor/runtime-core.js', 'js/artmentor/runtime-widgets.js', 'js/artmentor/effects.js'] as $file) {
        expect($html)->toContain($file . '?v=' . filemtime(public_path($file)))
            ->and(file_get_contents(public_path($file)))->not->toContain('{{')->not->toContain('@json');
    }
    expect($html)->toContain('id="pb-runtime-css"')
        ->toContain('window.PB_CSRF = ')->toContain('window.PB_PARTICLES_URL = ')
        ->not->toContain('function pbSwitchTab')->not->toContain('window.pbEffectsRuntime')->not->toContain('.pb-seq{')
        ->and(file_get_contents(public_path('js/artmentor/runtime-widgets.js')))->toContain('function pbSwitchTab')->toContain("'X-CSRF-TOKEN': window.PB_CSRF")
        ->and(file_get_contents(public_path('js/artmentor/effects.js')))->toContain('window.pbEffectsRuntime = true');
});

test('the desktop nav-menu flyout shares one css rule per style instead of repeating inline styles', function () {
    $kids = array_map(fn ($i) => ['label' => 'زیر ' . $i, 'url' => '/sub-' . $i], range(1, 5));
    Menu::create(['name' => 'اصلی', 'location' => 'hw_menu', 'items' => [['label' => 'خانه', 'url' => '/'], ['label' => 'خدمات', 'url' => '/services', 'children' => $kids]]]);
    $html = renderContainer(['id' => 'c_hw', 'type' => 'container', 'layout' => [], 'style' => [], 'advanced' => [],
        'children' => [['id' => 'w_hw', 'type' => 'widget', 'widget' => 'nav-menu', 'content' => ['menuLocation' => 'hw_menu'], 'style' => [], 'advanced' => []]]]);

    preg_match('/<nav class="pb-nm-([^"]+)" id="\1"/', $html, $m);
    $uid = $m[1];
    preg_match('#<div id="' . $uid . '_desktop">(.*?)</div><div id="' . $uid . '_toggle_wrap">#s', $html, $d);

    expect($d[1])->not->toContain('style=')->not->toContain('onmouseenter')
        ->and(substr_count($d[1], '<li class="pb-nm-fly-item '))->toBe(7)
        ->and($html)->toContain("#{$uid} #{$uid}_desktop .pb-nm-s0{list-style:none;margin:0;padding:0;")
        ->toContain("#{$uid} #{$uid}_desktop .pb-nm-s1{position:relative}")
        // همان handler قبلی z-index هاور، یک‌بار در اسکریپت ویجت
        ->toContain('root.querySelectorAll(".pb-nm-fly-item").forEach(function(li){li.addEventListener("mouseenter"');
    // هر ۷ آیتم (۲ سطح‌بالا + ۵ زیرمنو) فقط ۲ کلاس <a> مشترک دارند (سطح‌بالا / زیرمنو)
    preg_match_all('#<a href="[^"]+" class="pb-nm-link[^"]*? (pb-nm-s\d+)"#', $d[1], $a);
    expect(count($a[1]))->toBe(7)->and(count(array_unique($a[1])))->toBe(2);
});

function hwHeaderPattern(string $desk, string $mob): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_pattern_select', $desk);
    Setting::set('bootstrap_theme_header_pattern_tablet_mobile', $mob);
}

test('a header pattern on every screen size does not render the hidden default header and its offcanvas for visitors', function () {
    $id = Page::create(['title' => 'HWALL', 'slug' => 'hw-all', 'status' => 'published', 'content' => '<section>HWALL</section>'])->id;
    hwHeaderPattern('page:' . $id, 'page:' . $id);
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<section>HWALL</section>')
        ->toContain('<div id="bsHdrDefault" class="bs-pat-default d-none">')
        ->not->toContain('<header class="bsc-main-header')->not->toContain('id="bsMobileMenu"');
});

test('a desktop-only header pattern keeps the default header and offcanvas for tablet/mobile', function () {
    $id = Page::create(['title' => 'HWDESK', 'slug' => 'hw-desk', 'status' => 'published', 'content' => '<section>HWDESK</section>'])->id;
    hwHeaderPattern('page:' . $id, 'default');

    expect($this->get('/')->assertOk()->getContent())->toContain('<header class="bsc-main-header')->toContain('id="bsMobileMenu"');
});

test('admins keep the hidden default header for the customizer live preview', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin');
    $admin->assignRole('admin');
    $id = Page::create(['title' => 'HWADM', 'slug' => 'hw-adm', 'status' => 'published', 'content' => '<section>HWADM</section>'])->id;
    hwHeaderPattern('page:' . $id, 'page:' . $id);

    expect($this->actingAs($admin)->get('/')->assertOk()->getContent())->toContain('<header class="bsc-main-header')->toContain('id="bsMobileMenu"');
});
