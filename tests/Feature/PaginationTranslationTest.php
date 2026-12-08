<?php

/**
 * خلاصه‌ی «Showing 1 to 12 of 33 results» صفحه‌بندی بوت‌استرپ ۵ لاراول از کلیدهای JSON
 * (`Showing`، `to`، `of`، `results`) می‌آید و `lang/fa.json` نبود ⇒ همه‌ی فهرست‌های تم
 * (فروشگاه، وبلاگ، جستجو، حساب) زیر صفحه‌بندی متن انگلیسی داشتند.
 */

use Illuminate\Pagination\LengthAwarePaginator;

it('خلاصه‌ی صفحه‌بندی بوت‌استرپ ۵ فارسی است', function () {
    app()->setLocale('fa');

    $html = (string) (new LengthAwarePaginator(range(1, 12), 33, 12, 1, ['path' => '/list']))
        ->links('pagination::bootstrap-5');

    expect($html)->toContain('نمایش')->toContain('تا')->toContain('از')->toContain('نتیجه')
        ->not->toContain('Showing')->not->toContain('results');
});
