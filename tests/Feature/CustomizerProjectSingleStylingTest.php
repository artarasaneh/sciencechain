<?php

use App\Models\Project;
use App\Models\Setting;
use App\Models\User;

/**
 * «پروژه‌ها ‹ طرح‌ها برای هر نوشته» (بوت‌استرپ کاستومایزر) — چرخه‌ی واقعی ذخیره
 * توگل مادر «طرح نوشته‌های تکی»، قبل و بعد از جداسازی RULES.md ۴.۱۰ باید بدون
 * تغییر سبز بماند. ۲۰ کلید project_single_*_style توسط GSE_STYLE_KEYS مشترک
 * کنترلر پوشش داده می‌شن (تست‌های عمومی GSE قبلاً اون‌ها رو چک می‌کنن، اینجا تکرار نشد).
 *
 * 🐛 رفع شد (به دستور صریح کاربر): ۱۶ از ۲۰ کلید سلکتور CSS واقعی نداشتن — در DB ذخیره/بازخوانی
 * می‌شدن ولی هیچ CSS واقعی روی سایت منتشرشده تولید نمی‌کردن. سلکتورها به $bsGseSelectors/
 * BSC_GSE_SELECTORS (هر دو layouts/app.blade.php) اضافه شدن، عیناً از bsEditMap موجود در
 * projects/show.blade.php (صفر حدس). ۴ کلید باقی‌مانده عمداً بدون سلکتور موندن (RULES.md ۴.۵):
 * شکل عنوان ۱/۲ (همون گپ platform-wide خواهر وبلاگی‌اش)، لینک‌های متا/دیدگاه‌ها (مدل Project
 * دسته‌بندی/سیستم دیدگاه ندارد).
 */
function pstActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function pstBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('project_single_style_enabled is persisted on publish', function () {
    pstActingAdmin($this);
    Setting::set('bootstrap_theme_project_single_style_enabled', '0');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', pstBase() + [
        'project_single_style_enabled' => true,
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_project_single_style_enabled'))->toBe('1');
});

test('a publish without project_single_style_enabled leaves it untouched', function () {
    pstActingAdmin($this);
    Setting::set('bootstrap_theme_project_single_style_enabled', '1');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', pstBase())->assertOk();

    expect(Setting::get('bootstrap_theme_project_single_style_enabled'))->toBe('1');
});

test('the customizer panel page loads with project-single-styling tiles and the master toggle', function () {
    pstActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="project-single-styling"')
        ->and($html)->toContain('id="pbcProjectSingleStyleEnabled"')
        ->and(substr_count($html, 'data-gse-open="project-single-'))->toBe(20);
});

/**
 * اثبات مستقیم رفع باگ: یک GSE style واقعی برای «عنوان» ست می‌شه و باید CSS واقعی
 * روی صفحه‌ی منتشرشده‌ی پروژه تولید بشه (نه فقط ذخیره در DB بدون اثر).
 */
test('a saved project_single_title_style actually renders real CSS on the published project page', function () {
    pstActingAdmin($this);
    $user = User::first() ?? User::create(['name' => 'pst', 'email' => 'pst@example.test', 'password' => bcrypt('x')]);
    $project = Project::create([
        'user_id' => $user->id, 'title' => 'پروژه استایل', 'slug' => 'pst-styling-' . uniqid(),
        'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now(), 'sort_order' => 1,
    ]);

    Setting::set('bootstrap_theme_project_single_title_style', json_encode(['typography' => ['normal' => ['color' => '#ff0000']]], JSON_UNESCAPED_UNICODE));

    $html = $this->get('/projects/' . $project->slug)->assertOk()->getContent();

    expect($html)->toContain('.bs-proj-s-title{color:#ff0000}');
});

/**
 * ۴ کلیدی که عمداً سلکتور نگرفتن (Honest Gap) باید همچنان در DB ذخیره بشن ولی هیچ CSS
 * واقعی تولید نکنن — تا کسی فکر نکنه این‌ها هم مثل بقیه کار می‌کنن.
 */
test('the 4 honest-gap style keys are still stored but produce no real CSS', function () {
    pstActingAdmin($this);
    $user = User::first() ?? User::create(['name' => 'pst2', 'email' => 'pst2@example.test', 'password' => bcrypt('x')]);
    $project = Project::create([
        'user_id' => $user->id, 'title' => 'پروژه گپ', 'slug' => 'pst-gap-' . uniqid(),
        'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now(), 'sort_order' => 1,
    ]);

    foreach (['project_single_related_heading_shape_1_style', 'project_single_related_heading_shape_2_style', 'project_single_related_meta_links_style', 'project_single_comments_style'] as $key) {
        Setting::set('bootstrap_theme_' . $key, json_encode(['typography' => ['normal' => ['color' => '#00ff00']]], JSON_UNESCAPED_UNICODE));
    }

    $html = $this->get('/projects/' . $project->slug)->assertOk()->getContent();

    expect($html)->not->toContain('#00ff00');
});
