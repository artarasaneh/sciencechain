<?php

use App\Models\Module;
use App\Models\Post;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * 🐛 ویجت «نوشته‌ها» ‹ «داده‌ها»: گزینه‌های «تاریخ به‌روزرسانی (شمسی/میلادی)» از ۲۰۲۶-۱۱-۱۶ در پنل بودند
 * ولی pbRenderPostsMetaItems() شاخه‌ی آن‌ها را نداشت ⇒ نه در کانواس (پیش‌نمایش سروری) نه در سایت چیزی
 * نمایش داده نمی‌شد.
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

test('posts meta items render the updated date in both calendars', function () {
    $post = new Post([
        'title' => 'تست',
        'content' => '<p>متن</p>',
        'published_at' => now()->subDays(3),
    ]);
    $post->updated_at = \Illuminate\Support\Carbon::create(2026, 12, 1, 10, 0, 0);
    $post->setRelation('user', new User(['name' => 'نویسنده']));

    $html = pbRenderPostsMetaItems($post, [['type' => 'updated'], ['type' => 'jupdated']]);

    expect($html)->toContain('<span>2026/12/01</span>')
        ->and($html)->toContain('<span>' . \App\Support\JalaliDate::format($post->updated_at) . '</span>');
});
