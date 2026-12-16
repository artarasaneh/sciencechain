<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * کانواس نسخه‌ی ۲ آرت‌منتور (۲۰۲۶-۱۲-۰۸) — قاعده‌ی کاربر: «هیچ تفاوتی بین ویرایشگر و صفحه‌ی
 * منتشرشده». این تست‌ها تضمین سطح سرور را قفل می‌کنند: HTML هر بخش و CSS برگه که کانواس
 * (canvas-render) می‌گیرد، عیناً همان رشته‌ای است که صفحه‌ی منتشرشده چاپ می‌کند (یک رندرر:
 * Modules\ArtMentor\Support\PageRenderer)؛ و iframe کانواس همان صفحه‌ی منتشرشده است.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }

    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

/**
 * کانتینرهای نمونه: بخش با ویجت‌های پایه، بخش تودرتو با کانتینر ردیفی، و بخش مخفی در موبایل.
 */
function cpContainers(): array
{
    $w = fn (string $id, string $type, array $content = []) => ['id' => $id, 'type' => 'widget', 'widget' => $type, 'content' => $content, 'style' => [], 'advanced' => []];

    return [
        ['id' => 'cp_s1', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => [
            // align_tablet/align_mobile ⇒ CSS واکنشگرا با @media واقعی (pbBuildResponsiveCss)
            $w('cp_w1', 'heading', ['text' => 'سلام کانواس', 'tag' => 'h2', 'fontSize' => ['value' => 40, 'unit' => 'px'], 'align_tablet' => 'center', 'align_mobile' => 'left']),
            $w('cp_w2', 'button', ['text' => 'کلیک', 'url' => '/contact']),
        ]],
        ['id' => 'cp_s2', 'type' => 'container', 'layout' => ['direction' => 'row', 'gap' => ['row' => 10, 'col' => 20, 'unit' => 'px']], 'style' => [], 'advanced' => [], 'children' => [
            ['id' => 'cp_c1', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => [
                $w('cp_w3', 'html', ['html' => '<p class="cp-html">HTML خام</p><script>window.cpRan = (window.cpRan || 0) + 1;</script>']),
            ]],
            ['id' => 'cp_c2', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => []],
        ]],
        ['id' => 'cp_s3', 'type' => 'container', 'layout' => [], 'style' => [], 'advanced' => ['responsive' => ['hideMobile' => true]], 'children' => [
            $w('cp_w4', 'html', ['html' => '<p>فقط دسکتاپ</p>']),
        ]],
    ];
}

/**
 * ادمین لاگین‌شده.
 */
function cpAdmin($test): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);

    return $admin;
}

test('canvas-render returns byte-identical section html and page css to the published page', function () {
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => cpContainers()]]);

    $published = $this->get(route('page.show', $page->slug))->assertOk()->getContent();

    cpAdmin($this);
    $res = $this->postJson(route('builder.canvas-render', $page), ['containers' => cpContainers()])->assertOk()->json();

    expect(array_keys($res['sections']))->toBe(['cp_s1', 'cp_s2', 'cp_s3']);
    foreach ($res['sections'] as $id => $html) {
        // تنها استثنای مجاز: <style> کلاس‌های مخفی که سایت «یک‌بار در هر درخواست» می‌گذارد و
        // کانواس همیشه در سرِ iframe دارد (_canvas_frame_head) — قاعده‌ها یکی‌اند.
        expect(str_contains($published, $html))->toBeTrue("section {$id} differs from the published page");
    }
    expect($res['responsiveCss'])->toContain('@media (max-width:1024px){[data-container-id="cp_w1"]')
        ->and($published)->toContain(trim($res['responsiveCss']))
        ->and($published)->toContain(trim($res['customCss']) === '' ? '<style>' : trim($res['customCss']));
});

test('canvas-render renders only the requested sections, css always for the whole page', function () {
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
    cpAdmin($this);

    $res = $this->postJson(route('builder.canvas-render', $page), ['containers' => cpContainers(), 'sections' => ['cp_s2']])->assertOk()->json();

    expect(array_keys($res['sections']))->toBe(['cp_s2'])
        ->and($res['sections']['cp_s2'])->toContain('data-container-id="cp_c1"')->toContain('cpRan')
        ->and($res)->toHaveKey('ms');
});

test('canvas frame is the published page itself, with an anchor instead of sections and no admin toolbar', function () {
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => cpContainers()]]);
    cpAdmin($this);

    $frame = $this->get(route('builder.canvas-frame', $page))->assertOk()->getContent();
    $published = $this->get(route('page.show', $page->slug))->assertOk()->getContent();

    expect($frame)->toContain('id="pb-canvas-anchor"')
        ->toContain('id="pb-canvas-responsive-css"')
        ->toContain('canvas-frame')
        ->not->toContain('data-container-id="cp_s1"')
        // همان runtime سایت (CSS/JS) در iframe
        ->toContain('css/artmentor/runtime.css')
        ->toContain('js/artmentor/runtime-core.js');
    // نوار ادمین سراسری روی صفحه‌ی منتشرشده‌ی ادمین هست، اما بازدیدکننده نمی‌بیند ⇒ کانواس هم نه
    expect($published)->toContain('data-container-id="cp_s1"');
    expect(preg_match('/id="(pb-admin-toolbar|admin-toolbar)[^"]*"/', $frame))->toBe(0);
});

test('canvas renders as a visitor sees the page (login widget shows its form), then restores the admin', function () {
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
    $login = [['id' => 'cp_l', 'type' => 'container', 'style' => [], 'children' => [['id' => 'cp_lw', 'type' => 'widget', 'widget' => 'login', 'content' => [], 'style' => [], 'advanced' => []]]]];

    $guestHtml = $this->get(route('page.show', $page->slug))->assertOk()->getContent();
    $admin = cpAdmin($this);
    $res = $this->postJson(route('builder.canvas-render', $page), ['containers' => $login])->assertOk()->json();

    // ادمین وارد است، اما کانواس همان فرم ورودی را نشان می‌دهد که بازدیدکننده می‌بیند
    expect($res['sections']['cp_l'])->toContain('type="password"');
    expect(auth()->id())->toBe($admin->id);
    expect(config('auth.defaults.guard'))->toBe('web');
    expect($guestHtml)->not->toBeEmpty();
});

test('canvas endpoints are admin-only', function () {
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);

    $this->get(route('builder.canvas-frame', $page))->assertRedirect();
    $this->postJson(route('builder.canvas-render', $page), ['containers' => []])->assertStatus(401);
});

test('builder editor passes canvas v2 urls', function () {
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
    cpAdmin($this);

    $this->get(route('builder.edit', $page))->assertOk()
        ->assertSee(json_encode(route('builder.canvas-frame', $page)), false)
        ->assertSee(json_encode(route('builder.canvas-render', $page)), false);
});

test('loop-item templates get canvas v2 too (the host grid cell; details: ArtMentorLoopItemCanvasTest)', function () {
    // تا ۲۰۲۶-۱۲-۰۸ الگوی آیتم حلقه روی کانواس قدیمی می‌ماند؛ حالا کانواس = بخش سایتی که شبکه‌ی میزبانش در آن است
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-tpl-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
    $page->forceFill(['template_type' => 'loop-item'])->save();
    cpAdmin($this);

    $this->get(route('builder.edit', $page))->assertOk()
        ->assertSee(json_encode(route('builder.canvas-frame', $page)), false)
        ->assertSee('window.PB_CANVAS_LOOP_ITEM = true', false);
});

test('footer builder canvas puts the sections inside the theme footer, without a second saved copy', function () {
    // ۲۰۲۶-۱۲-۰۸ — پاورقی‌ساز (__footer__) روی سایت داخل <footer class="site-footer"> قالب است؛ کانواس
    // قبلاً آن را وسط صفحه (محتوای برگه) می‌گذاشت و نسخه‌ی ذخیره‌شده را هم پایین تکرار می‌کرد.
    $footer = Page::firstOrCreate(['slug' => '__footer__'], ['title' => 'Footer Builder', 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
    $footer->forceFill(['config' => ['containers' => cpContainers()]])->save();
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);

    // سایت: پاورقی ساخته‌شده داخل نوار پاورقی قالب
    $site = $this->get(route('page.show', $page->slug))->assertOk()->getContent();
    $siteFooter = substr($site, strpos($site, '<footer class="site-footer" data-pb-page'));
    expect($siteFooter)->toContain('سلام کانواس');

    cpAdmin($this);
    $frame = $this->get(route('builder.canvas-frame', $footer))->assertOk()->getContent();
    expect(substr_count($frame, 'id="pb-canvas-anchor"'))->toBe(1);
    $at = strpos($frame, 'id="pb-canvas-anchor"');
    $footerAt = strpos($frame, '<footer class="site-footer" data-pb-page="' . $footer->id . '"');
    expect($footerAt)->not->toBeFalse()
        ->and($at)->toBeGreaterThan($footerAt)
        // بخش‌ها را ویرایشگر تزریق می‌کند؛ نسخه‌ی ذخیره‌شده دوباره چاپ نمی‌شود
        ->and($frame)->not->toContain('سلام کانواس');

    // برگه‌ی معمولی همچنان نشانگر را در محتوای صفحه دارد، نه در پاورقی
    $pageFrame = $this->get(route('builder.canvas-frame', $page))->assertOk()->getContent();
    expect(substr_count($pageFrame, 'id="pb-canvas-anchor"'))->toBe(1)
        ->and(strpos($pageFrame, 'id="pb-canvas-anchor"'))->toBeLessThan(strpos($pageFrame, '<footer class="site-footer" data-pb-page'));
});

test('header builder shows on the site in place of the default header, and its canvas edits it in place', function () {
    // ۲۰۲۶-۱۲-۰۸ (تصمیم کاربر) — سربرگ‌ساز (__header__) از حذف RedParts در هیچ ویوی قالب رندر نمی‌شد؛ حالا
    // مثل پاورقی‌ساز جای <header> پیش‌فرض قالب می‌نشیند و کانواسش نشانگر را داخل همان <header> می‌گذارد.
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);

    // بدون سربرگ‌ساز ⇒ سربرگ پیش‌فرض قالب
    $plain = $this->get(route('page.show', $page->slug))->assertOk()->getContent();
    expect($plain)->toContain('<header class="bsc-main-header')->not->toContain('bsc-builder-header');

    $header = Page::firstOrCreate(['slug' => '__header__'], ['title' => 'Header Builder', 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
    $header->forceFill(['config' => ['containers' => cpContainers()]])->save();

    $site = $this->get(route('page.show', $page->slug))->assertOk()->getContent();
    $siteHeader = substr($site, strpos($site, '<header class="site-header bsc-builder-header" data-pb-page="' . $header->id . '"'));
    expect($site)->not->toContain('<header class="bsc-main-header')
        ->and(strpos($site, 'bsc-builder-header'))->not->toBeFalse()
        ->and(substr($siteHeader, 0, strpos($siteHeader, '</header>')))->toContain('سلام کانواس');

    cpAdmin($this);
    $frame = $this->get(route('builder.canvas-frame', $header))->assertOk()->getContent();
    expect(substr_count($frame, 'id="pb-canvas-anchor"'))->toBe(1);
    $at = strpos($frame, 'id="pb-canvas-anchor"');
    $headerAt = strpos($frame, '<header class="site-header bsc-builder-header" data-pb-page="' . $header->id . '"');
    expect($headerAt)->not->toBeFalse()
        ->and($at)->toBeGreaterThan($headerAt)
        ->and($at)->toBeLessThan(strpos($frame, '</header>', $headerAt))
        ->and($frame)->not->toContain('سلام کانواس');
});

test('update clears the never-shown header builder content (with a backup) so no site header changes, and rollback restores it', function () {
    // ۲۰۲۶-۱۲-۰۸ (تصمیم کاربر: «خالی کن») — محتوای قبلی سربرگ‌ساز تا این نسخه روی هیچ صفحه‌ای دیده نمی‌شد؛ بدون
    // این migration با آپدیت ناگهان جای سربرگ فعلی هر سایت می‌نشست.
    $migration = require base_path('modules/ArtMentor/Database/Migrations/2026_12_08_000003_clear_hidden_header_builder.php');
    $backupDir = storage_path('app/artmentor-backups/header-builder-2026-12-08');
    \Illuminate\Support\Facades\File::deleteDirectory($backupDir);

    $header = Page::firstOrCreate(['slug' => '__header__'], ['title' => 'Header Builder', 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
    $header->forceFill(['config' => ['version' => '1.0', 'containers' => cpContainers()]])->save();
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);

    $migration->up();

    expect($header->fresh()->config)->toBe(['version' => '1.0', 'containers' => []])
        ->and(json_decode(json_decode(file_get_contents($backupDir . '/pages-' . $header->id . '.json'), true)['config'], true)['containers'])->toBe(cpContainers());
    $site = $this->get(route('page.show', $page->slug))->assertOk()->getContent();
    expect($site)->toContain('<header class="bsc-main-header')->not->toContain('bsc-builder-header');

    // تکرار بی‌اثر؛ برگشت فقط وقتی سربرگ‌ساز هنوز خالی است
    $migration->up();
    $migration->down();
    expect($header->fresh()->config['containers'])->toBe(cpContainers());
    $header->forceFill(['config' => ['containers' => []]])->save();
    $header->forceFill(['config' => ['containers' => [['id' => 'new_c', 'type' => 'container', 'children' => []]]]])->save();
    $migration->down();
    expect($header->fresh()->config['containers'][0]['id'])->toBe('new_c');

    \Illuminate\Support\Facades\File::deleteDirectory($backupDir);
});

test('sample header (seed route and header:seed) keeps its content-sized cells on one line', function () {
    // ۲۰۲۶-۱۲-۰۸ — «سربرگ نمونه» سه سلول هم‌عرض (⅓) داشت ⇒ منو زیر جستجو می‌رفت و «تماس با ما» دو خط می‌شد.
    // حالا یک منبع (Support\HeaderSample) برای هر دو مسیر، سلول‌های لوگو/اکشن به اندازه‌ی محتوا و دکمه nowrap.
    $this->artisan('header:seed', ['--force' => true])->assertSuccessful();
    $config = Page::where('slug', '__header__')->value('config');
    $row = $config['containers'][0]['children'][0]['children'];
    expect(array_column(array_column($row, 'advanced'), 'flexCustom'))->toBe([
        ['grow' => 0, 'shrink' => 0, 'basis' => 'content'],
        ['grow' => 1, 'shrink' => 1, 'basis' => '0%'],
        ['grow' => 0, 'shrink' => 0, 'basis' => 'content'],
    ]);

    cpAdmin($this);
    $this->get(route('admin.header-builder.seed', ['force' => 1]))->assertRedirect();
    expect(Page::where('slug', '__header__')->value('config')['containers'][0]['children'][0]['children'][2]['children'][2]['content']['text'])->toBe('تماس با ما');

    $page = Page::create(['title' => 'HS', 'slug' => 'hs-page-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
    $site = $this->get(route('page.show', $page->slug))->assertOk()->getContent();
    $header = substr($site, strpos($site, '<header class="site-header bsc-builder-header"'));
    $header = substr($header, 0, strpos($header, '</header>'));
    expect($header)->toContain('flex:0 0 content')
        ->and($header)->toMatch('#<a href="/page/contact"[^>]*white-space:nowrap#u');
});
