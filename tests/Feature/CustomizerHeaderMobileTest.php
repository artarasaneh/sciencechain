<?php

/**
 * «سربرگ ‹ سربرگ (موبایل)» (بوت‌استرپ کاستومایزر) — audit ۲۰۲۶-۱۰-۱۶.
 */

test('the mobile menu shows no dead «حساب کاربری» link for a logged-in user when there is no account page', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $user = \App\Models\User::factory()->create();
    $html = $this->actingAs($user)->get('/')->assertOk()->getContent();

    $i = strpos($html, '<div class="bs-mm-account"');
    $acc = substr($html, $i, (int) strpos($html, '</div>', $i) - $i);
    // بدون ماژول فروشگاه ⇒ مثل منوی دسکتاپ هیچ لینک «حساب کاربری» (قبلاً href="#" بی‌اثر)
    expect($acc)->not->toContain('href="#"')->not->toContain('حساب کاربری');
});

test('visitors still get the «ورود / ثبت‌نام» button in the mobile menu', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('href="' . route('login') . '" class="btn btn-outline-secondary w-100 mb-2"><i class="fa-regular fa-user bs-mm-account-icon"></i> ورود / ثبت‌نام</a>');
});

test('logged-in users get a working «خروج» (logout) button in the mobile menu, visitors do not', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $needle = '<form method="POST" action="' . route('logout') . '" class="bs-mm-logout">';

    expect($this->get('/')->getContent())->not->toContain($needle);

    $user = \App\Models\User::factory()->create();
    $html = $this->actingAs($user)->get('/')->assertOk()->getContent();
    $i = strpos($html, $needle);
    expect($i)->not->toBeFalse();
    $form = substr($html, $i, (int) strpos($html, '</form>', $i) - $i);
    expect($form)->toContain('name="_token"')->toContain('type="submit"')->toContain('خروج');
});
