<?php

use App\Models\Page;

/**
 * Search Console ‹ «Alternate page with proper canonical tag» (۲۰۲۶-۱۱-۲۴): آدرس‌هایی که فقط کوئری‌استرینگ اضافه داشتند و
 * ۲۰۰ می‌دادند ⇒ 301 به آدرس اصلی.
 */

beforeEach(fn () => app(\App\Services\ThemeService::class)->activate('bootstrap-classic'));

test('?page=1 redirects to the url without page, keeping other params', function () {
    $this->get('/blog?page=1')->assertStatus(301)->assertRedirect(url('/blog'));
    $this->get('/search?q=seo&page=1')->assertStatus(301)->assertRedirect(url('/search') . '?q=seo');
    $this->get('/blog?page=2')->assertOk();
});

test('?amp is dropped with a 301', function () {
    $this->get('/blog?amp')->assertStatus(301)->assertRedirect(url('/blog'));
    $this->get('/blog?amp=1&page=3')->assertStatus(301)->assertRedirect(url('/blog') . '?page=3');
});

test('old WordPress params on the home page redirect home, podcast posts to /podcast when it exists', function () {
    $this->get('/?p=123')->assertStatus(301)->assertRedirect(url('/'));
    $this->get('/?page_id=9')->assertStatus(301)->assertRedirect(url('/'));
    $this->get('/?post_type=podcast&p=31811')->assertStatus(301)->assertRedirect(url('/'));

    Page::create(['title' => 'پادکست', 'slug' => 'podcast', 'content' => 'x', 'status' => 'published']);
    $this->get('/?post_type=podcast&p=31811')->assertStatus(301)->assertRedirect(url('/podcast'));
});

test('WordPress path pagination /<page>/page/N redirects to the clean url', function () {
    // گزارش سئوی ۴ آذر ۱۴۰۵، بند ۲: این شکل روی سایت ۴۰۴ می‌داد (صفحه‌بندی این سایت ?page=N است)
    $this->get('/blog/page/2')->assertStatus(301)->assertRedirect(url('/blog'));
    $this->get('/projects/page/12')->assertStatus(301)->assertRedirect(url('/projects'));
    $this->get('/' . rawurlencode('قرارداد-طراحی-سایت') . '/page/3')->assertStatus(301)
        ->assertRedirect(url('/' . rawurlencode('قرارداد-طراحی-سایت')));
    // «page» بدون عدد دست نمی‌خورد (‎/page/{slug} روت قدیمی خودِ سایت است و دست این میدل‌ور نیست)
    // و مسیرهای داخلی «_» هم نه: /_bsc/page/{id} پیش‌نمایش سازنده است، نه صفحه‌بندی
    $pg = Page::create(['title' => 'الگو', 'slug' => 'pgn-' . uniqid(), 'content' => 'x', 'status' => 'published']);
    expect($this->get('/blog/page/x')->status())->not->toBe(301)
        ->and($this->get('/_bsc/page/' . $pg->id)->status())->not->toBe(301);
});

test('clean urls, admin, POST and JSON requests are untouched', function () {
    $this->get('/blog')->assertOk();
    $this->get('/admin/posts?page=1')->assertStatus(302);            // ورود لازم ⇒ ریدایرکت لاگین، نه حذف page
    expect($this->get('/admin/posts?page=1')->headers->get('Location'))->not->toBe(url('/admin/posts'));
    expect($this->getJson('/blog?page=1')->status())->not->toBe(301)
        ->and($this->post('/blog?page=1')->status())->not->toBe(301);
});
