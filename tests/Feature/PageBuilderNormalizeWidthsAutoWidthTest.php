<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

test('saving a row container whose child has a non-numeric width ("auto") does not 500', function () {
    // محیط تست (SQLite/RefreshDatabase) هیچ ماژولی را فعال نمی‌داند، پس
    // ArtMentorServiceProvider (و با آن migration ستون `config` جدول pages)
    // رجیستر نمی‌شود — عیناً همون الگوی ArtMentorCanvasDataDrivenWidgetsTest.php.
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    // «نام‌های fluent» (`->name()` بعد از `::post()`) فقط توی nameList ثبت
    // می‌شن اگه refreshNameLookups() دستی صدا زده شه — طبق کامنت خودِ
    // RouteCollection::refreshNameLookups، چون فعال‌سازی ماژول اینجا بعد از
    // بوت عادی اپ اتفاق می‌افته (همون یافته‌ی فورک قبلی، ۲۰۲۶-۱۰-۱۸).
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }

    $router = app('router');
    if (! $router->has('builder.save')) {
        $this->fail('route builder.save هنوز رجیستر نشده — ArtMentorServiceProvider فعال نشد');
    }

    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $page = Page::create([
        'title'   => 'تست عرض auto',
        'slug'    => 'test-auto-width-' . uniqid(),
        'content' => '',
        'config'  => ['containers' => []],
        'status'  => 'draft',
    ]);

    $config = [
        'containers' => [
            [
                'id'       => 'c1',
                'type'     => 'container',
                'layout'   => ['direction' => 'row'],
                'children' => [
                    [
                        'id'     => 'c1a',
                        'type'   => 'container',
                        'layout' => ['direction' => 'column', 'width' => ['value' => 'auto', 'unit' => '%']],
                        'children' => [],
                    ],
                    [
                        'id'     => 'c1b',
                        'type'   => 'container',
                        'layout' => ['direction' => 'column', 'width' => ['value' => 50, 'unit' => '%']],
                        'children' => [],
                    ],
                ],
            ],
        ],
    ];

    $this->postJson("/api/builder/{$page->id}/save", ['config' => $config])
        ->assertOk()
        ->assertJson(['success' => true]);

    // همون منطق نرمال‌سازی موجود (نه رفتار جدید) مقدار 'auto' را — که برای
    // محاسبه‌ی سهم درصدی صفر در نظر گرفته می‌شود — با یک عدد واقعی (۰)
    // جایگزین می‌کند؛ یعنی داده‌ی قدیمی/نامعتبر با همین ذخیره‌ی بعدی خودش
    // ترمیم می‌شود (دقیقاً طبق RULES.md ۱.۳: رفع سطح کد نه پچ DB، ولی خودِ
    // مسیر ذخیره‌ی عادی داده‌ی قدیمی را هم اصلاح می‌کند). کانتینر دومِ عددی
    // هم سالم ذخیره شده.
    $savedChildren = $page->fresh()->config['containers'][0]['children'];
    expect($savedChildren[0]['layout']['width']['value'])->toBe(0)
        ->and($savedChildren[1]['layout']['width']['value'])->toBeNumeric();
});

test('a row whose children are ALL non-numeric width stays a no-op (no division by zero)', function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }

    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $page = Page::create([
        'title'   => 'تست عرض auto همه',
        'slug'    => 'test-auto-width-all-' . uniqid(),
        'content' => '',
        'config'  => ['containers' => []],
        'status'  => 'draft',
    ]);

    $config = ['containers' => [[
        'id' => 'c2', 'type' => 'container', 'layout' => ['direction' => 'row'],
        'children' => [
            ['id' => 'c2a', 'type' => 'container', 'layout' => ['direction' => 'column', 'width' => ['value' => 'auto', 'unit' => '%']], 'children' => []],
            ['id' => 'c2b', 'type' => 'container', 'layout' => ['direction' => 'column', 'width' => ['value' => 'auto', 'unit' => '%']], 'children' => []],
        ],
    ]]];

    $this->postJson("/api/builder/{$page->id}/save", ['config' => $config])
        ->assertOk()
        ->assertJson(['success' => true]);
});
