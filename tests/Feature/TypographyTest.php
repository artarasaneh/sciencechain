<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «تایپوگرافی» (بوت‌استرپ کاستومایزر) — باگ‌های audit ۲۰۲۶-۱۰-۱۶.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function typoActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('selector lists split only on top-level commas', function () {
    expect(bs_split_selector_list('input, textarea, select'))->toBe(['input', 'textarea', 'select'])
        ->and(bs_split_selector_list(':is(h1, .h1:not(h1, h2)), p'))->toBe([':is(h1, .h1:not(h1, h2))', 'p']);
    // هاور روی هر تکه‌ی سطح بالا، نه وسط پرانتز
    $css = bs_global_style_css(['typography' => ['hover' => ['color' => '#123456']]], ':is(a, b), c');
    expect($css)->toContain(':is(a, b):hover, c:hover{');
});

test('H1..H6 / headings beat Bootstrap .hN utility classes (page title is <h1 class="h3">)', function () {
    typoActingAdmin($this);
    Setting::set('bootstrap_theme_h1_style', json_encode(['typography' => ['normal' => ['fontSize' => ['value' => 41, 'unit' => 'px']]]]));
    Setting::set('bootstrap_theme_headings_style', json_encode(['typography' => ['normal' => ['color' => '#0a0b0c']]]));
    $page = \App\Models\Page::create(['title' => 'برگه', 'slug' => 'typo-h1', 'content' => '<p>x</p>', 'status' => 'published']);
    $html = $this->get('/typo-h1')->assertOk()->getContent();
    expect($html)->toContain('<h1 class="h3 mb-4 bs-tb-inline">برگه</h1>')
        ->toContain(':is(h1, .h1:not(h1, h2, h3, h4, h5, h6)){font-size:41px}')
        ->toContain(':is(h1, h2, h3, h4, h5, h6, :is(.h1, .h2, .h3, .h4, .h5, .h6):not(h1, h2, h3, h4, h5, h6)){color:#0a0b0c}')
        // آینه‌ی پیش‌نمایش زنده همان سلکتورها را دارد
        ->toContain('"h1_style":":is(h1, .h1:not(h1, h2, h3, h4, h5, h6))"');
});

test('the admin panel itself never loads a font from a CDN (absolute rule; Google only on the site when opted in)', function () {
    typoActingAdmin($this);
    Setting::set('bootstrap_theme_typo_google_fonts_enabled', '1');
    Setting::set('bootstrap_theme_typo_google_fonts', 'Lalezar');
    foreach (['/admin/dashboard', '/admin/themes/bootstrap-classic/customizer'] as $u) {
        // تگ واقعی <link>/@import — نه متن راهنمای پنل یا رشته‌ی آینه‌ی پیش‌نمایش
        expect($this->get($u)->assertOk()->getContent())->not->toMatch('/<link[^>]+fonts\.(googleapis|bunny)|@import[^;]+fonts\.googleapis/');
    }
    // layouts/app ریشه (کپی RedParts) ۲۰۲۶-۱۲-۰۸ حذف شد؛ layout سایت حالا همان قالب پایه است
    foreach (['views/admin/layouts/app', 'views/layouts/guest', 'views/welcome', 'themes/bootstrap-classic/views/layouts/app'] as $v) {
        expect(file_get_contents(resource_path($v . '.blade.php')))->not->toMatch('/<link[^>]+fonts\.(googleapis|bunny)/');
    }
});

/** مسیر یک فایل فونت واقعی از پکیج‌های npm خود پروژه. */
function typoFontFixture(string $rel): \Illuminate\Http\UploadedFile
{
    $path = base_path('node_modules/' . $rel);

    return new \Illuminate\Http\UploadedFile($path, basename($path), null, null, true);
}

test('font upload: real files are stored, fakes / scripted SVG / wrong extension are rejected', function () {
    typoActingAdmin($this);
    \Illuminate\Support\Facades\Storage::fake('public');
    $url = '/admin/themes/bootstrap-classic/customizer/font';

    foreach ([
        'woff2' => '@fontsource/lato/files/lato-latin-400-normal.woff2',
        'woff' => '@fontsource/lato/files/lato-latin-400-normal.woff',
        'ttf' => '@tabler/icons-webfont/dist/fonts/tabler-icons-filled.ttf',
        'eot' => '@mdi/font/fonts/materialdesignicons-webfont.eot',
    ] as $ext => $rel) {
        $r = $this->post($url, ['format' => $ext, 'file' => typoFontFixture($rel)], ['Accept' => 'application/json'])->assertOk();
        expect($r->json('url'))->toMatch('#^/storage/fonts/[0-9a-f-]+\.' . $ext . '$#');
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists(substr($r->json('url'), strlen('/storage/')));
    }

    $fake = \Illuminate\Http\UploadedFile::fake()->createWithContent('x.woff2', '<?php echo 1;');
    $this->post($url, ['format' => 'woff2', 'file' => $fake], ['Accept' => 'application/json'])->assertStatus(422);
    $evil = \Illuminate\Http\UploadedFile::fake()->createWithContent('x.svg', '<svg><font id="a"/><script>alert(1)</script></svg>');
    $this->post($url, ['format' => 'svg', 'file' => $evil], ['Accept' => 'application/json'])->assertStatus(422);
    $ok = \Illuminate\Http\UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><defs><font id="a"><font-face font-family="A"/></font></defs></svg>');
    $this->post($url, ['format' => 'svg', 'file' => $ok], ['Accept' => 'application/json'])->assertOk();
    $wrong = typoFontFixture('@fontsource/lato/files/lato-latin-400-normal.woff2');
    $this->post($url, ['format' => 'woff', 'file' => $wrong], ['Accept' => 'application/json'])->assertStatus(422);
});

test('custom fonts publish into @font-face on the site; editor + Google families reach the editors', function () {
    typoActingAdmin($this);
    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
    $this->postJson('/admin/themes/bootstrap-classic/customizer', $base + [
        'typo_custom_fonts' => [
            ['family' => 'Brand Sans', 'weight' => '700', 'style' => 'italic', 'files' => ['woff2' => '/storage/fonts/a.woff2', 'eot' => '/storage/fonts/a.eot']],
            ['family' => 'Empty Card', 'weight' => '400', 'style' => 'normal', 'files' => []],
        ],
        'typo_editor_fonts' => ['Tahoma'],
        'typo_google_fonts_enabled' => true,
        'typo_google_fonts' => "Lalezar; Roboto:700,400\nبد'نام",
    ])->assertOk();

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain("@font-face{font-family:'Brand Sans';src:url('/storage/fonts/a.eot?#iefix') format('embedded-opentype'),url('/storage/fonts/a.woff2') format('woff2');font-weight:700;font-style:italic;font-display:swap}")
        ->not->toContain('Empty Card')
        ->toContain('href="https://fonts.googleapis.com/css2?family=Lalezar:wght@400;700&amp;family=Roboto:wght@400;700&amp;display=swap"');
    expect(\App\Support\CustomFonts::editorFamilies())->toContain('Brand Sans')->toContain('Lalezar')->toContain('Roboto')->toContain('Tahoma')->not->toContain('Empty Card');

    // خاموش ⇒ هیچ درخواستی به گوگل (پیش‌فرض)
    Setting::set('bootstrap_theme_typo_google_fonts_enabled', '0');
    expect($this->get('/')->getContent())->not->toMatch('/<link[^>]+fonts\.googleapis/');
});

test('unsafe family names / font URLs are rejected; old single-card settings still render', function () {
    typoActingAdmin($this);
    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
    $u = '/admin/themes/bootstrap-classic/customizer';
    $this->postJson($u, $base + ['typo_custom_fonts' => [['family' => "a'};body{x:y", 'files' => []]]])->assertStatus(422);
    $this->postJson($u, $base + ['typo_custom_fonts' => [['family' => 'A', 'files' => ['woff2' => "javascript:alert(1)"]]]])->assertStatus(422);
    $this->postJson($u, $base + ['typo_editor_fonts' => ['<b>']])->assertStatus(422);

    // کارت تکیِ قدیمی (قبل از ۲۰۲۶-۱۰-۱۶) بدون ذخیره‌ی دوباره روی سایت کار می‌کند
    Setting::set('bootstrap_theme_typo_custom_font_name', 'Old Font');
    Setting::set('bootstrap_theme_typo_custom_font_woff2', '/storage/fonts/old.woff2');
    expect($this->get('/')->getContent())->toContain("@font-face{font-family:'Old Font';src:url('/storage/fonts/old.woff2') format('woff2')");
    expect($this->get($u)->getContent())->toContain('"family":"Old Font"');
});
