<?php

use App\Models\Project;

/**
 * تک‌پروژه هیچ متای توضیحات/canonical/OG نداشت (پیدا‌شده ضمن انتقال artarasaneh.com، ۲۰۲۶-۱۱-۱۰).
 */

test('single project outputs description, canonical and og tags', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Project::create(['title' => 'پروژه‌ی سئو', 'slug' => 'seo-proj', 'excerpt' => 'خلاصه‌ی اختصاصی این پروژه برای موتورهای جستجو',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()]);

    $html = $this->get('/projects/seo-proj')->assertOk()->getContent();

    expect($html)->toContain('<meta name="description" content="خلاصه‌ی اختصاصی این پروژه برای موتورهای جستجو"')
        ->toContain('<link rel="canonical" href="' . url('/projects/seo-proj') . '"')
        ->toContain('property="og:description"');
});
