<?php

use App\Models\Page;
use App\Models\Setting;
use App\Support\QuickContactBox;

/**
 * «جعبه تماس سریع» (App\Support\QuickContactBox) — جعبه‌ی برگه‌ی انتخاب‌شده
 * کنار دکمه‌ی تماس «پاورقی ثابت» + جزء تأخیر رندرش.
 */

function qcPage(string $status = 'published'): Page
{
    return Page::create(['title' => 'تماس', 'slug' => 'qc-' . uniqid(), 'status' => $status,
        'content' => '<p class="qc-e2e">۰۲۱-۱۲۳</p><img src="/qc.png" alt="">']);
}

function qcHome(): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_footer_extra_enabled', '1');

    return test()->get('/')->assertOk()->getContent();
}

test('default selection or an unpublished page means no box', function () {
    expect(QuickContactBox::render())->toBe('');
    Setting::set('bootstrap_theme_footer_extra_quick_contact_select', 'page:' . qcPage('draft')->id);
    expect(QuickContactBox::render())->toBe('');
});

test('a selected page renders a hidden box with its content', function () {
    Setting::set('bootstrap_theme_footer_extra_quick_contact_select', 'page:' . qcPage()->id);

    expect(QuickContactBox::render())->toContain('id="bsFxQc" data-qc-on')->toContain(' hidden>')
        ->toContain('<div class="bs-fx-qc-body"><p class="qc-e2e">')->not->toContain('bs-qc-tpl');
});

test('with delay the box content sits inside a template', function () {
    Setting::set('bootstrap_theme_footer_extra_quick_contact_select', 'page:' . qcPage()->id);
    Setting::set('bootstrap_theme_speed_delay_quick_contact_box', '1');

    expect(QuickContactBox::render())->toContain('<div class="bs-fx-qc-body"><template class="bs-qc-tpl"><p class="qc-e2e">');
});

test('on the live page the contact button shows for a box even without a direct link', function () {
    $html = qcHome();
    expect($html)->toMatch('#id="bsFxContact"[^>]*hidden#')->not->toContain('id="bsFxQc"');

    Setting::set('bootstrap_theme_footer_extra_quick_contact_select', 'page:' . qcPage()->id);
    $html = qcHome();
    expect($html)->not->toMatch('#id="bsFxContact"[^>]*hidden#')
        ->toContain('id="bsFxQc"')->toContain('window.bsQuickContactPreview');
});
