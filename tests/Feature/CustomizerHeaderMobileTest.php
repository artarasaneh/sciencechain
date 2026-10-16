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
