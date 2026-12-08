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

test('loop-item templates stay on the old canvas (no published page to mirror)', function () {
    $page = Page::create(['title' => 'CP', 'slug' => 'cp-tpl-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
    $page->forceFill(['template_type' => 'loop-item'])->save();
    cpAdmin($this);

    $html = $this->get(route('builder.edit', $page))->assertOk()->getContent();
    expect($html)->toContain('window.PB_CANVAS_FRAME_URL = null')
        ->not->toContain(route('builder.canvas-frame', $page));
});
