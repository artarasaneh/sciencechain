<?php

use App\Models\Project;
use App\Models\Setting;
use App\Models\User;

/**
 * «پروژه‌ها ‹ استایل دهی آرشیو» (بوت‌استرپ کاستومایزر) — audit دوم، ۲۰۲۶-۱۰-۱۷.
 * این صفحه فقط ۱۲ کاشی GSE خالی است (بدون هیچ فیلد/رفتار اختصاصی)؛ ذخیره/قوانین/dirty-tracking
 * از قبل توسط تست‌های عمومی GSE پوشش داده شده (CustomizerPublishChangesOnlyTest). تست‌های زیر فقط
 * دو چیز اختصاصی همین بخش را اثبات می‌کنند: پنل همان ۱۲ کاشی را دارد (با title، طبق رفع باگ
 * RULES.md ۲.۲)، و هیچ «هانست گپ»ی نیست — هر ۱۲ کلید واقعاً یک سلکتور CSS معتبر دارد که روی
 * صفحه‌ی منتشرشده‌ی پروژه‌ها اثر واقعی می‌گذارد.
 */
function pastyActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function pastyBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the customizer panel page loads with all 12 project-archive-styling tiles, each with a title attribute', function () {
    pastyActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="project-archive-styling"')
        ->and(substr_count($html, 'data-gse-open="project-archive-'))->toBe(12);

    // 🐛 رفع‌شده: قبلاً هیچ‌کدام از ۱۲ کاشی title نداشتند؛ «آیکون ادامه مطلب» واقعاً truncate می‌شود
    // (scrollWidth 90px > clientWidth 73px در 1400px) و بدون title متن کامل هیچ‌جا دیده نمی‌شد.
    preg_match('/<div class="pbc-page" data-page="project-archive-styling">.*?<\/div>\s*<\/div>/s', $html, $m);
    $section = $m[0] ?? '';
    expect(substr_count($section, 'data-gse-open="project-archive-'))->toBe(12)
        ->and(substr_count($section, 'title="'))->toBeGreaterThanOrEqual(12)
        ->and($section)->toContain('title="آیکون ادامه مطلب"');
});

test('each of the 12 project_archive_*_style keys renders real CSS on the published /projects page (no honest gap)', function () {
    pastyActingAdmin($this);
    $user = User::first() ?? User::create(['name' => 'pas', 'email' => 'pas@example.test', 'password' => bcrypt('x')]);
    Project::create([
        'user_id' => $user->id, 'title' => 'پروژه‌ی تست استایل آرشیو', 'slug' => 'pas-styling-' . uniqid(),
        'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now(),
    ]);

    $selectors = [
        'project_archive_container_style' => '.bs-proj-container',
        'project_archive_posts_style' => '.bs-proj-post',
        'project_archive_icon_style' => '.bs-proj-icon',
        'project_archive_image_style' => '.bs-proj-image',
        'project_archive_title_style' => '.bs-proj-title',
        'project_archive_meta_style' => '.bs-proj-meta',
        'project_archive_readmore_style' => '.bs-proj-readmore',
        'project_archive_readmore_icon_style' => '.bs-proj-readmore-icon',
        'project_archive_meta_avatar_style' => '.bs-proj-meta-avatar',
        'project_archive_meta_author_style' => '.bs-proj-meta-author',
        'project_archive_meta_date_style' => '.bs-proj-meta-date',
        'project_archive_excerpt_style' => '.bs-proj-excerpt',
    ];

    foreach ($selectors as $key => $cssSelector) {
        Setting::set('bootstrap_theme_' . $key, json_encode(['typography' => ['normal' => ['color' => '#123456']]], JSON_UNESCAPED_UNICODE));
    }

    $html = $this->get('/projects')->assertOk()->getContent();

    foreach ($selectors as $key => $cssSelector) {
        expect($html)->toContain($cssSelector . '{color:#123456}');
    }
});

test('a publish without the project_archive_*_style keys leaves them untouched', function () {
    pastyActingAdmin($this);
    Setting::set('bootstrap_theme_project_archive_title_style', json_encode(['typography' => ['normal' => ['color' => '#654321']]]));

    $this->postJson('/admin/themes/bootstrap-classic/customizer', pastyBase())->assertOk();

    expect(Setting::get('bootstrap_theme_project_archive_title_style'))->toBe(json_encode(['typography' => ['normal' => ['color' => '#654321']]]));
});
