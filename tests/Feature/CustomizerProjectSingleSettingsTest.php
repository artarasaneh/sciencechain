<?php

use App\Models\Project;
use App\Models\Setting;
use App\Models\User;

/**
 * «پروژه‌ها ‹ تنظیمات برای هر نوشته» (بوت‌استرپ کاستومایزر) — چرخه‌ی واقعی
 * ذخیره→رندر (RULES.md ۴.۲) برای هر ۶ فیلد این بخش، قبل و بعد از
 * جداسازی RULES.md ۴.۱۰ باید بدون تغییر سبز بماند.
 */
function pssActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function pssBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('every project-single-settings field is persisted as its own setting on publish', function () {
    pssActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $payload = pssBase() + [
        'project_single_sidebar' => 'right',
        'project_single_features' => ['author', 'date'],
        'project_single_title_meta_enabled' => true,
        'project_single_meta_block_enabled' => true,
        'project_single_related_columns' => '2',
        'project_single_related_title' => 'نمونه‌کارهای نزدیک',
    ];

    $this->postJson($url, $payload)->assertOk();

    expect(Setting::get('bootstrap_theme_project_single_sidebar'))->toBe('right')
        ->and(json_decode(Setting::get('bootstrap_theme_project_single_features'), true))->toBe(['author', 'date'])
        ->and(Setting::get('bootstrap_theme_project_single_title_meta_enabled'))->toBe('1')
        ->and(Setting::get('bootstrap_theme_project_single_meta_block_enabled'))->toBe('1')
        ->and(Setting::get('bootstrap_theme_project_single_related_columns'))->toBe('2')
        ->and(Setting::get('bootstrap_theme_project_single_related_title'))->toBe('نمونه‌کارهای نزدیک');
});

/**
 * 🐛 رفع شد (audit دوم ۲۰۲۶-۱۰-۱۷): «عنوان نوشته های مرتبط» سمت پنل هیچ `maxlength` نداشت
 * (سرور `max:200` دارد) ⇒ تایپ بیش از ۲۰۰ کاراکتر کل درخواست «انتشار» را ۴۲۲ می‌کرد و همه‌ی
 * تغییرات دیگرِ همان انتشار (مثلاً «نوارکناری») را هم از دست می‌داد.
 */
test('the panel input has a client-side maxlength matching the server rule (200)', function () {
    pssActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('id="pbcProjectSingleRelatedTitle" maxlength="200"');
});

test('publishing a related-title longer than 200 chars 422s and does not silently save it', function () {
    pssActingAdmin($this);

    $resp = $this->postJson('/admin/themes/bootstrap-classic/customizer', pssBase() + [
        'project_single_related_title' => str_repeat('ط', 201),
    ]);

    $resp->assertStatus(422)->assertJsonValidationErrors(['project_single_related_title']);
});

test('a publish without the project-single-settings keys leaves them untouched', function () {
    pssActingAdmin($this);
    Setting::set('bootstrap_theme_project_single_sidebar', 'left');
    Setting::set('bootstrap_theme_project_single_related_title', 'قبلی');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', pssBase())->assertOk();

    expect(Setting::get('bootstrap_theme_project_single_sidebar'))->toBe('left')
        ->and(Setting::get('bootstrap_theme_project_single_related_title'))->toBe('قبلی');
});

test('clearing the related-title text field really empties it in storage', function () {
    pssActingAdmin($this);
    Setting::set('bootstrap_theme_project_single_related_title', 'old');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', pssBase() + [
        'project_single_related_title' => '',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_project_single_related_title'))->toBe('');
});

function pssCreatePublishedProjects($n): \Illuminate\Support\Collection
{
    $user = User::first() ?? User::create(['name' => 'pss', 'email' => 'pss@example.test', 'password' => bcrypt('x')]);
    return collect(range(1, $n))->map(function ($i) use ($user) {
        return Project::create([
            'user_id' => $user->id,
            'title' => 'پروژه تک ' . $i,
            'slug' => 'pss-project-' . $i . '-' . uniqid(),
            'content' => '<p>محتوای پروژه ' . $i . '</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($i),
            'sort_order' => $i,
        ]);
    });
}

test('the real published single-project page reflects sidebar, related-columns and related-title settings', function () {
    pssActingAdmin($this);
    $projects = pssCreatePublishedProjects(3);
    $target = $projects->first();

    Setting::set('bootstrap_theme_project_single_sidebar', 'full-width');
    Setting::set('bootstrap_theme_project_single_related_columns', '2');
    Setting::set('bootstrap_theme_project_single_related_title', 'نمونه‌کارهای نزدیک');

    $html = $this->get('/projects/' . $target->slug)->assertOk()->getContent();

    expect($html)->toContain('class="bs-proj-single container-fluid px-4 py-4"')
        ->and(substr_count($html, 'data-bs-ps-relcol'))->toBeGreaterThan(0)
        ->and($html)->toContain('col-md-6')
        ->and($html)->toContain('>نمونه‌کارهای نزدیک<');
});

test('the date feature toggle actually hides the date on the real page (only wired feature)', function () {
    pssActingAdmin($this);
    pssCreatePublishedProjects(1);
    $target = Project::first();

    Setting::set('bootstrap_theme_project_single_features', json_encode([], JSON_UNESCAPED_UNICODE));
    $withoutDate = $this->get('/projects/' . $target->slug)->assertOk()->getContent();
    expect($withoutDate)->toMatch('/data-bs-ps="date"\s+style="display:none"/');

    Setting::set('bootstrap_theme_project_single_features', json_encode(['date'], JSON_UNESCAPED_UNICODE));
    $withDate = $this->get('/projects/' . $target->slug)->assertOk()->getContent();
    expect($withDate)->toMatch('/data-bs-ps="date"\s*>/')
        ->and($withDate)->not->toMatch('/data-bs-ps="date"\s+style="display:none"/');
});

test('related_columns=none hides the related-projects block entirely', function () {
    pssActingAdmin($this);
    pssCreatePublishedProjects(3);
    $target = Project::first();

    Setting::set('bootstrap_theme_project_single_related_columns', 'none');

    $html = $this->get('/projects/' . $target->slug)->assertOk()->getContent();

    expect($html)->toMatch('/id="bsPsRelated"\s+style="display:none"/');
});

/**
 * «هانست گپ»‌های از قبل موجود (نه رگرسیون این جداسازی، RULES.md ۴.۵/۱.۱):
 * title_meta_enabled/meta_block_enabled ذخیره می‌شن ولی رندر ندارن (برخلاف «وبلاگ»، اینجا
 * اسکرین‌شات/تصریح مرجعی برای تفسیر رفتارشان داده نشده). «دسته‌بندی‌ها»/«برچسب‌ها»/«بازدید پست»
 * اصلاً مدل Project ستون/رابطه‌ی معادل ندارند.
 */
test('title_meta_enabled/meta_block_enabled are stored but have zero effect on the real page (honest gap)', function () {
    pssActingAdmin($this);
    pssCreatePublishedProjects(1);
    $target = Project::first();

    // مُهر ضداسپم `time()` را با دقت ثانیه دارد (و `travel()` جابه‌جایش نمی‌کند)؛ دو رندر که از مرز یک
    // ثانیه رد شوند فقط در همین meta فرق دارند، پس پیش از مقایسه برداشته می‌شود (همان CustomizerBlogSearchTest)
    $render = fn () => preg_replace('/<meta name="spam-ts" content="[^"]*">/', '',
        $this->get('/projects/' . $target->slug)->assertOk()->getContent());

    $without = $render();

    Setting::set('bootstrap_theme_project_single_title_meta_enabled', '1');
    Setting::set('bootstrap_theme_project_single_meta_block_enabled', '1');
    $with = $render();

    expect($without)->toBe($with);
});

/**
 * 🐛 رفع شد: «نویسنده»/«تصویر نوشته»/«مطالب قبلی و بعدی» قبلاً هیچ اثری روی رندر واقعی
 * نداشتند (همیشه نشون داده می‌شدن، مستقل از این Setting). پیش‌فرض سرور هم این سه را شامل
 * می‌شود تا نصب‌های بدون Setting ذخیره‌شده دقیقاً همون ظاهر قبلی (این سه همیشه نمایان) را ببینند.
 */
test('author/featured-image/prev-next toggles in the features setting now actually hide the real page content', function () {
    pssActingAdmin($this);
    $user = User::first() ?? User::create(['name' => 'pss2', 'email' => 'pss2@example.test', 'password' => bcrypt('x')]);
    $projects = collect([1, 2, 3])->map(fn ($i) => Project::create([
        'user_id' => $user->id, 'title' => 'پروژه نویسنده ' . $i, 'slug' => 'pss-author-' . $i . '-' . uniqid(),
        'content' => '<p>x</p>', 'featured_image' => 'projects/pss-featured.png', 'status' => 'published',
        'published_at' => now()->subMinutes($i), 'sort_order' => $i,
    ]));
    $target = $projects->first();

    Setting::set('bootstrap_theme_project_single_features', json_encode([], JSON_UNESCAPED_UNICODE));
    $withoutAll = $this->get('/projects/' . $target->slug)->assertOk()->getContent();
    expect($withoutAll)->toMatch('/data-bs-ps="author"\s+style="display:none"/')
        ->and($withoutAll)->toContain('object-fit:cover;display:none;')
        ->and($withoutAll)->toMatch('/bs-proj-s-nav"\s+data-bs-ps="prev-next"\s+style="display:none !important"/');

    Setting::set('bootstrap_theme_project_single_features', json_encode(['author', 'featured-image', 'prev-next'], JSON_UNESCAPED_UNICODE));
    $withAll = $this->get('/projects/' . $target->slug)->assertOk()->getContent();
    expect($withAll)->toMatch('/data-bs-ps="author"\s*>/')
        ->and($withAll)->not->toMatch('/data-bs-ps="author"\s+style="display:none"/')
        ->and($withAll)->not->toContain('object-fit:cover;display:none;')
        ->and($withAll)->not->toMatch('/bs-proj-s-nav"\s+data-bs-ps="prev-next"\s+style="display:none !important"/');
});

/**
 * نصب تازه/بدون هیچ Setting ذخیره‌شده‌ای باید دقیقاً همون ظاهر قبل از این باگ‌فیکس را ببیند:
 * نویسنده/تصویر/مطالب قبلی‌بعدی همیشه نمایان.
 */
test('a fresh install with no saved features setting still shows author/image/prev-next by default', function () {
    pssActingAdmin($this);
    $user = User::first() ?? User::create(['name' => 'pss3', 'email' => 'pss3@example.test', 'password' => bcrypt('x')]);
    $projects = collect([1, 2])->map(fn ($i) => Project::create([
        'user_id' => $user->id, 'title' => 'پروژه تازه ' . $i, 'slug' => 'pss-fresh-' . $i . '-' . uniqid(),
        'content' => '<p>x</p>', 'featured_image' => 'projects/pss-fresh.png', 'status' => 'published',
        'published_at' => now()->subMinutes($i), 'sort_order' => $i,
    ]));
    $target = $projects->first();

    $html = $this->get('/projects/' . $target->slug)->assertOk()->getContent();

    expect($html)->toMatch('/data-bs-ps="author"\s*>/')
        ->and($html)->not->toMatch('/data-bs-ps="author"\s+style="display:none"/')
        ->and($html)->not->toContain('object-fit:cover;display:none;')
        ->and($html)->not->toMatch('/bs-proj-s-nav"\s+data-bs-ps="prev-next"\s+style="display:none !important"/');
});
