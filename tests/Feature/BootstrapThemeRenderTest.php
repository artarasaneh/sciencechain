<?php

use App\Models\Page;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;

/**
 * تست‌های رندر قالب بوت‌استرپ: المان‌های نوار سربرگ/پاورقی، توابع کمکی و «تنظیمات صفحه خانه».
 */

/** قالب بوت‌استرپ برای تست‌های HTTP فعال می‌شود. */
function bsActivateTheme(): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
}

/** ساخت یک المان نوار سربرگ با مقدار پیش‌فرض gap. */
function bsEl(string $type, array $extra = []): array
{
    return array_merge(['id' => 'x', 'type' => $type, 'gap' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true]], $extra);
}

/** رندر یک المان. */
function bsRender(array $item): string
{
    return bs_render_topbar_element($item, null, null, 'سایت تست');
}

test('logo element falls back to the site name text', function () {
    expect(bsRender(bsEl('logo')))->toContain('bsc-topbar-el-logo-text')->toContain('سایت تست');
});

test('unknown element type renders nothing', function () {
    expect(bsRender(bsEl('no-such-type')))->toBe('');
});

test('button element renders text, link and icon position', function () {
    $html = bsRender(bsEl('button', ['buttonText' => 'تماس', 'link' => '/contact', 'buttonIcon' => 'fa-solid fa-phone', 'iconPosition' => 'after']));
    expect($html)->toContain('bsc-el-button')->toContain('href="/contact"')->toContain('تماس');
    expect(strpos($html, 'تماس'))->toBeLessThan(strpos($html, 'fa-solid fa-phone')); // آیکون بعد از متن
});

test('search element renders a dropdown form or inline form by type', function () {
    expect(bsRender(bsEl('search', ['searchType' => 'dropdown'])))->toContain('data-bs-toggle="dropdown"')->toContain('bsc-el-search-input');
    expect(bsRender(bsEl('search', ['searchType' => 'form-1'])))->not->toContain('data-bs-toggle="dropdown"')->toContain('bsc-el-search-box');
});

test('menu element falls back to the default main menu', function () {
    expect(bsRender(bsEl('menu', ['menu' => 'first'])))->toContain('bsc-el-menu')->toContain('nav-link');
});

test('social element lists configured networks', function () {
    Setting::set('bootstrap_theme_header_social_networks', json_encode([['title' => 'tg', 'type' => 'icon', 'icon' => 'fa-brands fa-telegram', 'image' => '', 'link' => 'https://t.me/x']]));
    expect(bsRender(bsEl('social')))->toContain('https://t.me/x')->toContain('fa-brands fa-telegram');
    expect(bsRender(bsEl('social', ['socialType' => 'dropdown', 'socialColumnar' => true])))->toContain('dropdown')->toContain('flex-column');
});

test('image divider icon-text shortcode and language elements render', function () {
    expect(bsRender(bsEl('image')))->toBe('');                                   // بدون تصویر
    expect(bsRender(bsEl('image', ['image' => '/a.png', 'link' => '/x'])))->toContain('bsc-el-image')->toContain('href="/x"');
    expect(bsRender(bsEl('divider', ['dividerType' => 'slash'])))->toContain('bsc-div-slash');
    expect(bsRender(bsEl('icon-text')))->toBe('');                               // خالی
    expect(bsRender(bsEl('icon-text', ['iconTextTitle' => 'تیتر', 'iconTextIcon' => 'fa-solid fa-phone'])))->toContain('bsc-el-it-title')->toContain('تیتر');
    expect(bsRender(bsEl('icon-subtitle', ['iconSubtitleTitle' => 'الف', 'iconSubtitleSubtitle' => 'ب'])))->toContain('bsc-el-it-sub');
    expect(bsRender(bsEl('custom-shortcode', ['customShortcodeCode' => '<b class="zz">SC</b>'])))->toContain('<b class="zz">SC</b>');
    expect(bsRender(bsEl('language-switcher')))->toContain('فارسی');
});

test('login popup shows a modal form for guests and an account link for users', function () {
    $guest = bsRender(bsEl('login-popup', ['loginButtonText' => 'ورود', 'registerEnabled' => true]));
    expect($guest)->toContain('modal')->toContain('name="password"')->toContain('ثبت‌نام');

    $this->actingAs(User::factory()->create());
    expect(bsRender(bsEl('login-popup', ['afterLoginButtonText' => 'حساب من'])))->toContain('حساب من')->not->toContain('name="password"');
});

test('avatar and visibility depend on authentication', function () {
    expect(bsRender(bsEl('logged-in-avatar')))->toBe('');
    expect(bsRender(bsEl('button', ['buttonText' => 'x', 'visibility' => 'logged-in'])))->toBe('');
    $user = User::factory()->create(['name' => 'علی']);
    $this->actingAs($user);
    expect(bsRender(bsEl('logged-in-avatar', ['avatarSize' => ['value' => 32, 'unit' => 'px']])))->toContain('bsc-el-avatar')->toContain('32px');
    expect(bsRender(bsEl('button', ['buttonText' => 'x', 'visibility' => 'logged-out'])))->toBe('');
});

test('bar renders only when a zone has items', function () {
    expect(bs_render_bar('header_main', 'main'))->toBe('');
    Setting::set('bootstrap_theme_header_main_left', json_encode([bsEl('button', ['buttonText' => 'MAIN'])]));
    $html = bs_render_bar('header_main', 'main');
    expect($html)->toContain('data-bsc-bar="main"')->toContain('bsc-main-left')->toContain('MAIN');
});

test('helper functions behave', function () {
    // عرض ستون‌های پاورقی جمعاً ۱۰۰٪
    foreach (['half-half', 'quarter-x4', 'sixth-x6', 'four6-one6-one6', 'fifth-x5'] as $key) {
        expect(round(array_sum(bs_footer_column_widths($key)), 2))->toBe(100.0);
    }
    expect(bs_footer_column_widths('nope'))->toBe([]);
    // نوار کناری وبلاگ
    expect(bs_sidebar_classes('right'))->toMatchArray(['main' => 'col-lg-9', 'right' => 'col-lg-3', 'left' => 'd-none', 'active' => true]);
    expect(bs_sidebar_classes('both-narrow')['main'])->toBe('col-lg-8');
    expect(bs_sidebar_classes('default')['active'])->toBeFalse();
    // الگوی دلخواه
    expect(bs_pattern_classes(false, false))->toBe('');
    expect(bs_pattern_classes(true, false))->toBe('d-lg-none');
    expect(bs_pattern_classes(true, true))->toBe('d-none');
    // منوی موبایل/مکان منو
    expect(bs_menu_location_for('footer'))->toBe('footer')->and(bs_menu_location_for('custom-3'))->toBe('custom_menu_3')->and(bs_menu_location_for(''))->toBe('main_menu');
});

test('site title uses the identity setting and divider html follows settings', function () {
    $fallback = bs_site_title();
    Setting::set('bootstrap_theme_site_identity_title', 'عنوان هویت');
    expect(bs_site_title())->toBe('عنوان هویت')->and($fallback)->not->toBe('عنوان هویت');

    expect(bs_divider_html('footer_divider'))->toBe('');
    Setting::set('bootstrap_theme_footer_divider', 'wave-basin');
    Setting::set('bootstrap_theme_footer_divider_transform', 'top-flip');
    expect(bs_divider_html('footer_divider'))->toContain('<path')->toContain('scaleY(-1) scaleX(-1)');
});

test('divider tablet/mobile heights and colors 2/3 are real for both dividers', function () {
    foreach (['footer_divider' => 'bsFooterDivider', 'title_breadcrumb_divider' => 'bsTitleDivider'] as $p => $id) {
        Setting::set('bootstrap_theme_' . $p, 'sharp-bump');
        Setting::set('bootstrap_theme_' . $p . '_height', '90');
        Setting::set('bootstrap_theme_' . $p . '_height_tablet', '90');
        Setting::set('bootstrap_theme_' . $p . '_height_mobile', '90');
        // پیش‌فرض‌ها: تک‌لایه، بدون <style> (همون خروجی قبلی)
        $plain = bs_divider_html($p, $id);
        expect(substr_count($plain, '<path'))->toBe(1)->and($plain)->not->toContain('<style>');

        Setting::set('bootstrap_theme_' . $p . '_height_tablet', '50');
        Setting::set('bootstrap_theme_' . $p . '_height_mobile', '20');
        Setting::set('bootstrap_theme_' . $p . '_color_2', '#ff0000');
        Setting::set('bootstrap_theme_' . $p . '_color_3', '#00ff00');
        $html = bs_divider_html($p, $id);
        expect(substr_count($html, '<path'))->toBe(3)
            ->and($html)->toContain('fill="#00ff00" transform="scale(1,0.7)"')
            ->and($html)->toContain('fill="#ff0000" transform="scale(1,0.85)"')
            ->and($html)->toContain('@media (max-width:1024px){#' . $id . '{height:50px!important}}')
            ->and($html)->toContain('@media (max-width:767px){#' . $id . '{height:20px!important}}');
    }
});

test('footer divider sits on the top edge of the footer (Elementor model), no page overflow above 100% width', function () {
    Setting::set('bootstrap_theme_footer_divider', 'sharp-bump');
    // لبه‌ی بالای <footer>: رنگ پیش‌فرض = رنگ صفحه (روی هر پس‌زمینه‌ی پاورقی دیده می‌شه)، پیش‌فرض قرینه‌ی عمودی، «پائین» برش می‌گردونه
    $top = fn () => bs_divider_html('footer_divider', 'bsFooterDivider', 'bs-fdiv', 'var(--bs-body-bg)', 'top');
    expect($top())->toContain('fill="var(--bs-body-bg)"')->toContain('transform:scaleY(-1);');
    Setting::set('bootstrap_theme_footer_divider_transform', 'bottom');
    expect($top())->not->toContain('scaleY(-1)');
    Setting::set('bootstrap_theme_footer_divider_gap_enabled', '1');
    expect($top())->toContain('margin-top:8px;')->not->toContain('margin-bottom:8px;');
    // نوار عنوان (لبه‌ی پائین) دست‌نخورده: «پائین» = بدون قرینه، فاصله = margin-bottom
    Setting::set('bootstrap_theme_title_breadcrumb_divider', 'sharp-bump');
    Setting::set('bootstrap_theme_title_breadcrumb_divider_gap_enabled', '1');
    expect(bs_divider_html('title_breadcrumb_divider', 'bsTitleDivider'))->toContain('fill="var(--bs-body-bg)"')->not->toContain('scaleY(-1)')->toContain('margin-bottom:8px;');

    // 🐛 عرض > ۱۰۰٪ قبلاً با margin:auto صفحه رو اسکرول افقی می‌داد ⇒ حاشیه‌ی منفی مساوی دو طرف
    expect(bs_divider_html('footer_divider'))->toContain('width:100%;height:100%;display:block;margin:0 auto;');
    Setting::set('bootstrap_theme_footer_divider_width', '150');
    expect(bs_divider_html('footer_divider'))->toContain('width:150%;height:100%;display:block;margin:0 -25%;');
});

test('divider tablet/mobile heights left empty inherit from the larger size (both dividers)', function () {
    foreach (['footer_divider' => 'bsFooterDivider', 'title_breadcrumb_divider' => 'bsTitleDivider'] as $p => $id) {
        Setting::set('bootstrap_theme_' . $p, 'sharp-bump');
        Setting::set('bootstrap_theme_' . $p . '_height', '50');
        expect(bs_divider_html($p, $id))->not->toContain('<style>'); // ذخیره‌نشده ⇒ «خودکار»
        Setting::set('bootstrap_theme_' . $p . '_height_tablet', '');
        Setting::set('bootstrap_theme_' . $p . '_height_mobile', '30');
        expect(bs_divider_html($p, $id))->not->toContain('max-width:1024px')->toContain('@media (max-width:767px){#' . $id . '{height:30px!important}}');
        Setting::set('bootstrap_theme_' . $p . '_height_tablet', '80');
        Setting::set('bootstrap_theme_' . $p . '_height_mobile', '');
        expect(bs_divider_html($p, $id))->toContain('@media (max-width:1024px){#' . $id . '{height:80px!important}}')->not->toContain('max-width:767px');
    }
    expect(bs_divider_inherit_value(null))->toBe('')->and(bs_divider_inherit_value(' '))->toBe('')->and(bs_divider_inherit_value('70'))->toBe(70);
});

test('the footer divider renders inside the footer element on the site', function () {
    bsActivateTheme();
    Setting::set('bootstrap_theme_footer_divider', 'sharp-bump');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toMatch('#<footer class="site-footer[^>]*>\s*(\{\{--.*?--\}\}\s*)?<div id="bsFooterDividerSlot" class="bs-fdiv-edge"><div id="bsFooterDivider"#s');
});

test('home page shows latest posts when configured', function () {
    bsActivateTheme();
    Setting::set('bootstrap_theme_home_display', 'latest-posts');
    $this->get('/')->assertOk()->assertViewIs('frontend.posts.index');
});

test('home page shows a plain static page as the front page', function () {
    bsActivateTheme();
    $page = Page::create(['title' => 'صفحه نخست', 'slug' => 'home-x', 'content' => '<p>محتوای-صفحه-نخست</p>', 'status' => 'published']);
    Setting::set('bootstrap_theme_home_display', 'static-page');
    Setting::set('bootstrap_theme_home_front_page', 'page:' . $page->id);
    $this->get('/')->assertOk()->assertSee('محتوای-صفحه-نخست', false);
});

test('posts page setting turns a page url into the blog listing', function () {
    bsActivateTheme();
    $page = Page::create(['title' => 'اخبار', 'slug' => 'news-x', 'content' => '<p>x</p>', 'status' => 'published']);
    Setting::set('bootstrap_theme_home_display', 'static-page');
    Setting::set('bootstrap_theme_home_posts_page', 'page:' . $page->id);
    $this->get('/news-x')->assertOk()->assertViewIs('frontend.posts.index');
});

test('home preview override works for admins only', function () {
    bsActivateTheme();
    Setting::set('bootstrap_theme_home_display', 'static-page');

    // مهمان: پارامتر پیش‌نمایش نادیده گرفته می‌شود (صفحه‌ی اصلی، نه لیست نوشته‌ها)
    $guest = $this->get('/?bs_pv_display=latest-posts')->assertOk();
    expect($guest->original->name())->not->toBe('frontend.posts.index');

    // ادمین: همان پارامتر، صفحه‌ی اصلی را به لیست نوشته‌ها تغییر می‌دهد (بدون ذخیره)
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin)->get('/?bs_pv_display=latest-posts')->assertOk()->assertViewIs('frontend.posts.index');
    expect(Setting::get('bootstrap_theme_home_display'))->toBe('static-page'); // ذخیره نشد
});

test('projects archive and single render and respect the disabled switch', function () {
    bsActivateTheme();
    $p = Project::create(['title' => 'پروژه‌ی-تست', 'slug' => 'tp', 'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()]);
    Project::create(['title' => 'پیش‌نویس-مخفی', 'slug' => 'draft-x', 'status' => 'draft']);

    $this->get('/projects')->assertOk()->assertSee('پروژه‌ی-تست')->assertDontSee('پیش‌نویس-مخفی');
    $this->get('/projects/tp')->assertOk()->assertSee('پروژه‌ی-تست');
    $this->get('/projects/draft-x')->assertNotFound();

    Setting::set('bootstrap_theme_project_module_disabled', '1');
    $this->get('/projects')->assertNotFound();
});

test('footer text color follows footer background luminance', function () {
    expect(bs_is_light_color('#F1F3F5'))->toBeTrue()->and(bs_is_light_color('#fff'))->toBeTrue();
    expect(bs_is_light_color('#212529'))->toBeFalse()->and(bs_is_light_color('#000'))->toBeFalse()->and(bs_is_light_color('نامعتبر'))->toBeFalse();
});

test('global seo description replaces the placeholder default with a single tag but keeps page descriptions', function () {
    bsActivateTheme();
    Setting::set('bootstrap_theme_seo_meta_tags_enabled', '1');
    Setting::set('bootstrap_theme_seo_short_description', 'توضیح-سراسری');

    $html = $this->get('/projects')->assertOk()->getContent();
    expect(substr_count($html, '<meta name="description"'))->toBe(1);
    expect($html)->toContain('<meta name="description" content="توضیح-سراسری">');
});

test('admin project crud stores, replaces and deletes the featured image', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    // ایجاد با تصویر
    $this->post('/admin/projects', ['title' => 'پروژه', 'status' => 'published', 'featured_image' => \Illuminate\Http\UploadedFile::fake()->image('a.png', 400, 300)])->assertRedirect();
    $project = Project::first();
    expect($project->featured_image)->toStartWith('projects/')->and($project->user_id)->toBe($admin->id);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($project->featured_image);
    $old = $project->featured_image;

    // فایل نامعتبر و بزرگ رد می‌شود و تصویر قبلی می‌ماند
    $this->put("/admin/projects/{$project->id}", ['title' => 'پروژه', 'status' => 'published', 'featured_image' => \Illuminate\Http\UploadedFile::fake()->create('x.txt', 5, 'text/plain')])->assertSessionHasErrors('featured_image');
    $this->put("/admin/projects/{$project->id}", ['title' => 'پروژه', 'status' => 'published', 'featured_image' => \Illuminate\Http\UploadedFile::fake()->image('big.png')->size(3000)])->assertSessionHasErrors('featured_image');
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($old);

    // جایگزینی: فایل قبلی حذف می‌شود
    $this->put("/admin/projects/{$project->id}", ['title' => 'پروژه', 'status' => 'published', 'featured_image' => \Illuminate\Http\UploadedFile::fake()->image('b.jpg')])->assertRedirect();
    $new = $project->fresh()->featured_image;
    expect($new)->not->toBe($old);
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($old);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($new);

    // حذف پروژه: فایل هم پاک می‌شود
    $this->delete("/admin/projects/{$project->id}")->assertRedirect();
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($new);
    expect(Project::count())->toBe(0);
});

test('customizer publish rejects oversized image data and accepts small images', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
    $url = '/admin/themes/bootstrap-classic/customizer';
    $small = 'data:image/png;base64,' . str_repeat('A', 300);
    $huge = 'data:image/png;base64,' . str_repeat('A', 70000);

    // تصویر کوچک: ذخیره می‌شود
    $this->postJson($url, $base + ['site_identity_icon' => $small, 'mobile_nav_items' => [['title' => 'x', 'type' => 'image', 'image' => $small, 'link' => '/']]])
        ->assertOk()->assertJson(['success' => true]);
    expect(Setting::get('bootstrap_theme_site_identity_icon'))->toBe($small);

    // آیکون بزرگ (فیلد رشته‌ای): رد می‌شود
    $this->postJson($url, $base + ['site_identity_icon' => $huge])->assertStatus(422)->assertJsonValidationErrors('site_identity_icon');

    // فیلد آرایه‌ای با تصویر بزرگ: رد می‌شود (قبلاً می‌توانست truncate یا ۵۰۰ بدهد) و مقدار قبلی دست‌نخورده می‌ماند
    $before = Setting::get('bootstrap_theme_mobile_nav_items');
    $this->postJson($url, $base + ['mobile_nav_items' => [['title' => 'x', 'type' => 'image', 'image' => $huge, 'link' => '/']]])
        ->assertStatus(422)->assertJsonValidationErrors('mobile_nav_items');
    expect(Setting::get('bootstrap_theme_mobile_nav_items'))->toBe($before);
});

test('both shape dividers have a GSE selector so their style tile reaches the site', function () {
    // 🐛 «پاورقی ‹ جداکننده» ‹ کاشی «جداکننده» قبلاً selector نداشت ⇒ فقط UI+ذخیره بود
    expect(bs_bar_gse_selectors())
        ->toHaveKey('title_breadcrumb_divider_style', '#bsTitleDivider')
        ->toHaveKey('footer_divider_style', '#bsFooterDivider');
});

test('publishing an emptied tablet/mobile divider height stores «auto» and the panel reads it back as empty', function () {
    bsActivateTheme();
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    Setting::set('bootstrap_theme_footer_divider_height_tablet', '80');
    Setting::set('bootstrap_theme_title_breadcrumb_divider_height_mobile', '70');

    $this->actingAs($admin)->postJson('/admin/themes/bootstrap-classic/customizer', [
        'footer_divider_height_tablet' => '',
        'title_breadcrumb_divider_height_mobile' => '',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_footer_divider_height_tablet'))->toBe('')
        ->and(Setting::get('bootstrap_theme_title_breadcrumb_divider_height_mobile'))->toBe('');
    $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()
        ->assertSee('window.pbcInitialFooterDividerHeightTablet = "";', false)
        ->assertSee('window.pbcInitialTitleDividerHeightMobile = "";', false);
});

test('GSE css writes tablet/mobile rules only for properties that change at that width', function () {
    $same = ['typography' => ['normal' => ['color' => '#111111', 'color_tablet' => '#111111', 'color_mobile' => '#111111']]];
    expect(bs_global_style_css($same, '.x'))->toBe(".x{color:#111111}\n"); // قبلاً سه بار همون rule

    $tabletOnly = ['typography' => ['normal' => ['color' => '#111111', 'color_tablet' => '#222222', 'fontWeight' => '700']]];
    // موبایل (fallback به دسکتاپ) باید رنگ تبلت رو برگردونه، ولی وزن تکراری نمی‌گیره
    expect(bs_global_style_css($tabletOnly, '.x'))->toBe(".x{color:#111111;font-weight:700}\n@media (max-width:1024px){.x{color:#222222}}\n@media (max-width:767px){.x{color:#111111}}\n");
});
