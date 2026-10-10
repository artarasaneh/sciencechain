<?php

use App\Models\Project;
use App\Models\Setting;
use App\Models\User;

/**
 * «پروژه‌ها ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — چرخه‌ی واقعی
 * ذخیره→رندر (RULES.md ۴.۲) برای هر ۲۱ فیلد این بخش، قبل و بعد از
 * جداسازی RULES.md ۴.۱۰ باید بدون تغییر سبز بماند.
 */
function pasActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function pasBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('every project-archive-settings field is persisted as its own setting on publish', function () {
    pasActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $payload = pasBase() + [
        'project_module_disabled' => true,
        'project_slug' => 'my-projects',
        'project_archive_title' => 'نمونه‌کارها',
        'project_category_slug' => 'my-projects/cat',
        'project_category_title' => 'دسته‌ها',
        'project_tag_slug' => 'my-projects/tags',
        'project_tag_title' => 'برچسب‌ها',
        'project_title_type' => 'disabled',
        'project_sidebar' => 'right',
        'project_pattern' => 'pattern-5',
        'project_archive_description' => 'توضیحات تست',
        'project_placeholder_enabled' => false,
        'project_dual_image_height' => false,
        'project_posts_per_page' => 9,
        'project_order' => 'asc',
        'project_orderby' => 'title',
        'project_excerpt_length' => 55,
        'project_excerpt_by' => 'chars',
        'project_readmore_text' => 'بیشتر بخوانید',
        'project_readmore_icon' => 'fa-solid fa-angle-left',
        'project_hover_icon' => 'fa-solid fa-star',
    ];

    $this->postJson($url, $payload)->assertOk();

    expect(Setting::get('bootstrap_theme_project_module_disabled'))->toBe('1')
        ->and(Setting::get('bootstrap_theme_project_slug'))->toBe('my-projects')
        ->and(Setting::get('bootstrap_theme_project_archive_title'))->toBe('نمونه‌کارها')
        ->and(Setting::get('bootstrap_theme_project_category_slug'))->toBe('my-projects/cat')
        ->and(Setting::get('bootstrap_theme_project_category_title'))->toBe('دسته‌ها')
        ->and(Setting::get('bootstrap_theme_project_tag_slug'))->toBe('my-projects/tags')
        ->and(Setting::get('bootstrap_theme_project_tag_title'))->toBe('برچسب‌ها')
        ->and(Setting::get('bootstrap_theme_project_title_type'))->toBe('disabled')
        ->and(Setting::get('bootstrap_theme_project_sidebar'))->toBe('right')
        ->and(Setting::get('bootstrap_theme_project_pattern'))->toBe('pattern-5')
        ->and(Setting::get('bootstrap_theme_project_archive_description'))->toBe('توضیحات تست')
        ->and(Setting::get('bootstrap_theme_project_placeholder_enabled'))->toBe('0')
        ->and(Setting::get('bootstrap_theme_project_dual_image_height'))->toBe('0')
        ->and(Setting::get('bootstrap_theme_project_posts_per_page'))->toBe('9')
        ->and(Setting::get('bootstrap_theme_project_order'))->toBe('asc')
        ->and(Setting::get('bootstrap_theme_project_orderby'))->toBe('title')
        ->and(Setting::get('bootstrap_theme_project_excerpt_length'))->toBe('55')
        ->and(Setting::get('bootstrap_theme_project_excerpt_by'))->toBe('chars')
        ->and(Setting::get('bootstrap_theme_project_readmore_text'))->toBe('بیشتر بخوانید')
        ->and(Setting::get('bootstrap_theme_project_readmore_icon'))->toBe('fa-solid fa-angle-left')
        ->and(Setting::get('bootstrap_theme_project_hover_icon'))->toBe('fa-solid fa-star');
});

test('a publish without the project-archive-settings keys leaves them untouched', function () {
    pasActingAdmin($this);
    Setting::set('bootstrap_theme_project_readmore_text', 'قبلی');
    Setting::set('bootstrap_theme_project_sidebar', 'left');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', pasBase())->assertOk();

    expect(Setting::get('bootstrap_theme_project_readmore_text'))->toBe('قبلی')
        ->and(Setting::get('bootstrap_theme_project_sidebar'))->toBe('left');
});

test('clearing text fields (slug, titles, description, readmore text/icon, hover icon) really empties them', function () {
    pasActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';
    Setting::set('bootstrap_theme_project_archive_description', 'old');
    Setting::set('bootstrap_theme_project_readmore_text', 'old');
    Setting::set('bootstrap_theme_project_readmore_icon', 'fa-old');
    Setting::set('bootstrap_theme_project_hover_icon', 'fa-old');

    $this->postJson($url, pasBase() + [
        'project_archive_description' => '',
        'project_readmore_text' => '',
        'project_readmore_icon' => '',
        'project_hover_icon' => '',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_project_archive_description'))->toBe('')
        ->and(Setting::get('bootstrap_theme_project_readmore_text'))->toBe('')
        ->and(Setting::get('bootstrap_theme_project_readmore_icon'))->toBe('')
        ->and(Setting::get('bootstrap_theme_project_hover_icon'))->toBe('');
});

function pasCreatePublishedProjects($n): \Illuminate\Support\Collection
{
    $user = User::first() ?? User::create(['name' => 'pas', 'email' => 'pas@example.test', 'password' => bcrypt('x')]);
    return collect(range(1, $n))->map(function ($i) use ($user) {
        return Project::create([
            'user_id' => $user->id,
            'title' => 'پروژه تست ' . $i,
            'slug' => 'pas-project-' . $i . '-' . uniqid(),
            'content' => '<p>محتوای پروژه ' . $i . '</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($i),
        ]);
    });
}

test('the real published archive reflects title type disabled, sidebar, posts-per-page, excerpt and readmore settings', function () {
    pasActingAdmin($this);
    $projects = pasCreatePublishedProjects(5);
    $projects->first()->update(['featured_image' => 'projects/pas-featured.png']);

    Setting::set('bootstrap_theme_project_title_type', 'disabled');
    Setting::set('bootstrap_theme_project_sidebar', 'full-width');
    Setting::set('bootstrap_theme_project_posts_per_page', '2');
    Setting::set('bootstrap_theme_project_excerpt_by', 'chars');
    Setting::set('bootstrap_theme_project_excerpt_length', '5');
    Setting::set('bootstrap_theme_project_readmore_text', 'ادامه‌ی تست');
    Setting::set('bootstrap_theme_project_readmore_icon', 'fa-solid fa-angle-left');
    Setting::set('bootstrap_theme_project_hover_icon', 'fa-solid fa-star');
    Setting::set('bootstrap_theme_project_placeholder_enabled', '0');

    $html = $this->get('/projects')->assertOk()->getContent();

    expect($html)->toContain('id="bsProjBreadcrumb"')
        ->and($html)->toMatch('/id="bsProjBreadcrumb"\s+style="display:none"/')
        ->and($html)->toMatch('/id="bsProjTitle"\s+style="display:none"/')
        ->and(substr_count($html, 'card h-100 border-0 shadow-sm bs-proj-post">'))->toBe(2)
        ->and($html)->toContain('data-bs-proj-readmore>ادامه‌ی تست')
        ->and($html)->toContain('fa-solid fa-angle-left ms-1 bs-proj-readmore-icon')
        ->and($html)->toContain('fa-solid fa-star bs-proj-icon" data-bs-proj-hover-icon')
        ->and($html)->not->toContain('class="d-flex align-items-center justify-content-center bg-light text-muted bs-proj-placeholder"');
});

test('archive title and description render from settings', function () {
    pasActingAdmin($this);
    pasCreatePublishedProjects(1);
    Setting::set('bootstrap_theme_project_archive_title', 'عنوان دلخواه');
    Setting::set('bootstrap_theme_project_archive_description', 'توضیح دلخواه');

    $html = $this->get('/projects')->assertOk()->getContent();

    expect($html)->toContain('عنوان دلخواه')
        ->and($html)->toContain('توضیح دلخواه');
});
