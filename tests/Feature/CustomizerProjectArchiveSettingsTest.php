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
        'project_archive_description_after' => true,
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
        ->and(Setting::get('bootstrap_theme_project_archive_description_after'))->toBe('1')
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
        ->and($html)->toMatch('/id="bsProjTitle"\s+style="overflow-wrap:break-word;word-break:break-word;display:none"/')
        ->and(substr_count($html, 'card h-100 border-0 shadow-sm bs-proj-post bs-blog-card-v">'))->toBe(2)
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

/**
 * 🐛 رفع شد (audit دوم، ۲۰۲۶-۱۰-۱۷): ۸ فیلد متنی این بخش (۶ نامک/عنوان + توضیحات بایگانی + ادامه‌مطلب)
 * سمت کلاینت maxlength نداشتن با وجود قانون سرور max:200/max:2000/max:100 — متن بلندتر کل درخواست
 * «انتشار» (همه‌ی کلیدها) را ۴۲۲ می‌کرد، همون کلاس باگ قبلاً در «وبلاگ ‹ صفحه جستجو»/«تنظیمات بایگانی».
 * اینجا فقط مرز دقیق سرور قفل می‌شود؛ خودِ maxlength کلاینت با Playwright واقعی (۸ فیلد با هم) بازتولید/تأیید شد.
 */
test('each of the 8 text fields accepts its exact server limit and rejects one char more, without clobbering the whole publish', function () {
    pasActingAdmin($this);
    $limits = [
        'project_slug' => 200,
        'project_archive_title' => 200,
        'project_category_slug' => 200,
        'project_category_title' => 200,
        'project_tag_slug' => 200,
        'project_tag_title' => 200,
        'project_archive_description' => 2000,
        'project_readmore_text' => 100,
    ];
    foreach ($limits as $field => $limit) {
        $this->postJson('/admin/themes/bootstrap-classic/customizer', pasBase() + [$field => str_repeat('آ', $limit)])
            ->assertOk();
        $this->postJson('/admin/themes/bootstrap-classic/customizer', pasBase() + [$field => str_repeat('آ', $limit + 1)])
            ->assertStatus(422)
            ->assertJsonValidationErrors([$field]);
    }
});

/**
 * 🐛 رفع شد (audit دوم، ۲۰۲۶-۱۰-۱۷): data-full (متن کامل پروژه، نه چکیده‌ی truncate‌شده) برای **همه‌ی**
 * بازدیدکننده‌ها در HTML چاپ می‌شد (فقط برای پیش‌نمایش زنده‌ی ادمین لازم است) — همون کلاس باگ قبلاً در
 * «وبلاگ ‹ تنظیمات بایگانی» رفع‌شده (posts/index.blade.php، $bsBlogIsAdmin).
 */
test('data-full (the untruncated excerpt source) is only printed for admins, never for anonymous visitors', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $projects = pasCreatePublishedProjects(1);
    $projects->first()->update(['content' => '<p>این یک دو سه چهار پنج محرمانهواژه هفت هشت نه ده</p>']);
    Setting::set('bootstrap_theme_project_excerpt_length', '5');

    $anon = $this->get('/projects')->assertOk()->getContent();
    expect($anon)->not->toContain('data-full="')
        ->and($anon)->not->toContain('محرمانهواژه');

    pasActingAdmin($this);
    $admin = $this->get('/projects')->assertOk()->getContent();
    expect($admin)->toContain('data-full="')
        ->and($admin)->toContain('محرمانهواژه');
});

/**
 * 🐛 رفع شد (audit دوم، ۲۰۲۶-۱۰-۱۷): پیش‌نمایش زنده‌ی «گزیده با حروف» ۳ کاراکتر کوتاه‌تر از سایت واقعی
 * بود (`slice(0, n-3)` در برابر `Str::limit($src, n)` واقعی سرور که خودِ n حرف + «...» برمی‌گرداند) —
 * همون کلاس باگ قبلاً در «وبلاگ ‹ تنظیمات بایگانی» رفع‌شده. اینجا فقط مقدار واقعی سمت سرور (مرجع درستی)
 * قفل می‌شود؛ تطابق با پیش‌نمایش زنده‌ی JS با Playwright واقعی (قبل از رفع fail می‌شد) تأیید شد.
 */
test('excerpt_by=chars on the real site matches Str::limit exactly (n chars + "...")', function () {
    pasActingAdmin($this);
    $projects = pasCreatePublishedProjects(1);
    $projects->first()->update(['content' => '<p>' . str_repeat('متن ', 30) . '</p>']);
    Setting::set('bootstrap_theme_project_excerpt_by', 'chars');
    Setting::set('bootstrap_theme_project_excerpt_length', '10');

    $html = $this->get('/projects')->assertOk()->getContent();
    $expected = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($projects->first()->content))), 10);
    expect($html)->toContain('>' . $expected . '<');
});

/**
 * 🐛 رفع شد (audit دوم، ۲۰۲۶-۱۰-۱۷): «عنوان بایگانی» تک‌کلمه‌ی بلند (تا ۲۰۰ حرف مجاز) یا «ادامه مطلب»
 * تک‌کلمه‌ی بلند (تا ۱۰۰ حرف مجاز)، بدون نقطه‌ی شکست، اسکرول افقی صفحه می‌ساختند (هندسه‌ی واقعی در
 * ۱۲۸۰/۳۹۰px با Playwright تأیید شد؛ همون کلاس باگ «وبلاگ ‹ صفحه جستجو»). اینجا فقط حضور استایل
 * word-break در HTML رندرشده قفل می‌شود.
 */
test('title, description, breadcrumb and readmore link guard against unbroken long text with word-break styles', function () {
    pasActingAdmin($this);
    pasCreatePublishedProjects(1);
    Setting::set('bootstrap_theme_project_archive_title', str_repeat('A', 200));
    Setting::set('bootstrap_theme_project_archive_description', str_repeat('B', 50));
    Setting::set('bootstrap_theme_project_readmore_text', str_repeat('C', 100));

    $html = $this->get('/projects')->assertOk()->getContent();

    expect($html)->toMatch('/id="bsProjTitle"\s+style="overflow-wrap:break-word;word-break:break-word;"/')
        ->and($html)->toMatch('/breadcrumb-item active"\s+style="overflow-wrap:break-word;word-break:break-word;"/')
        ->and($html)->toMatch('/bs-proj-desc"\s+id="bsProjDesc"\s+style="overflow-wrap:break-word;word-break:break-word;"/')
        ->and($html)->toMatch('/bs-proj-readmore"\s+style="overflow-wrap:break-word;word-break:break-word;"/');
});

/**
 * ✅ فیچر واقعی شد (audit دوم، ۲۰۲۶-۱۰-۱۷ — تصمیم صریح کاربر: «پاریتی کامل با وبلاگ بساز»). قبلاً
 * Honest Gap بود (فقط disabled واقعی، ۴ گزینه‌ی دیگه مثل default رفتار می‌کردن). الان هر ۶ گزینه عیناً
 * منطق BlogArchiveSettings::titleContentFor/titleBarOverride را reuse می‌کنند (پورت کامل).
 */
test('project title_type now fully implements all 6 options (custom-image/shortcode/page-content really render, title-breadcrumb overrides the global bar)', function () {
    pasActingAdmin($this);
    pasCreatePublishedProjects(1);
    $pageForTitle = \App\Models\Page::create(['title' => 'برگه‌ی عنوان آزمایشی', 'slug' => 'pas-title-page-' . uniqid(), 'content' => '<p>محتوای-آزمایشی-یکتا-۱۲۳۴</p>', 'status' => 'published']);

    Setting::set('bootstrap_theme_project_title_type', 'custom-shortcode');
    Setting::set('bootstrap_theme_project_title_shortcode', '<div id="t-shortcode-marker">علامت-کد-کوتاه</div>');
    $html1 = $this->get('/projects')->assertOk()->getContent();
    expect($html1)->toContain('علامت-کد-کوتاه')
        ->and($html1)->toMatch('/id="bsProjBreadcrumb"\s+style="display:none"/');

    Setting::set('bootstrap_theme_project_title_type', 'custom-page-content');
    Setting::set('bootstrap_theme_project_title_page', (string) $pageForTitle->id);
    $html2 = $this->get('/projects')->assertOk()->getContent();
    expect($html2)->toContain('محتوای-آزمایشی-یکتا-۱۲۳۴');

    Setting::set('bootstrap_theme_project_title_type', 'custom-image');
    Setting::set('bootstrap_theme_project_title_image', '/storage/projects/title-test.png');
    $html3 = $this->get('/projects')->assertOk()->getContent();
    expect($html3)->toContain('src="/storage/projects/title-test.png"');

    Setting::set('bootstrap_theme_project_title_type', 'default');
    Setting::set('bootstrap_theme_project_title_image', '');
    Setting::set('bootstrap_theme_project_title_shortcode', '');
    Setting::set('bootstrap_theme_project_title_page', '');
});

/**
 * ✅ فیچر واقعی شد (audit دوم، ۲۰۲۶-۱۰-۱۷ — تصمیم صریح کاربر: «فیچر واقعی بساز»). قبلاً Honest Gap
 * جدید پیدا‌شده بود («الگو» ذخیره می‌شد ولی هیچ مصرف‌کننده‌ای نداشت). الان
 * ProjectArchiveSettings::pattern()/layout()/itemClasses() عیناً منطق BlogArchiveSettings را
 * reuse می‌کنند (بدون کپی/دوبار تعریف ۱۵ الگو) و چیدمان واقعی صفحه را عوض می‌کنند.
 */
test('project_pattern now really changes the rendered archive layout (grid/card classes)', function () {
    pasActingAdmin($this);
    pasCreatePublishedProjects(3);

    Setting::set('bootstrap_theme_project_pattern', '');
    $default = $this->get('/projects')->assertOk()->getContent();
    preg_match('/class="([^"]*)" id="bsProjGrid"/', $default, $defaultGrid);
    expect($default)->toContain('bs-blog-card-v')
        ->and($defaultGrid[1] ?? '')->not->toContain('bs-blog-grid-zigzag');

    Setting::set('bootstrap_theme_project_pattern', 'pattern-8');
    $zigzag = $this->get('/projects')->assertOk()->getContent();
    preg_match('/class="([^"]*)" id="bsProjGrid"/', $zigzag, $zigzagGrid);
    expect($zigzagGrid[1] ?? '')->toContain('bs-blog-grid-zigzag')
        ->and($zigzag)->toContain('bs-blog-card-h');
    expect($zigzag)->not->toBe($default);

    expect(method_exists(\App\Support\ProjectArchiveSettings::class, 'pattern'))->toBeTrue();
    Setting::set('bootstrap_theme_project_pattern', '');
});

/**
 * 🔍 Honest Gapهای باقی‌مانده (مستند از جداسازی ۲۰۲۶-۱۰-۱۰، تأیید دوباره در audit دوم ۲۰۲۶-۱۰-۱۷):
 * ۴ فیلد «نامک/عنوان دسته‌بندی» و «نامک/عنوان برچسب‌ها» هنوز هیچ مصرف‌کننده‌ای ندارند — ساخت صفحات
 * واقعی دسته‌بندی/برچسب پروژه‌ها (route + مدل + migration) یک فیچر کاملاً جدا و بزرگ‌تر از این بخش است
 * (گزارش شد، با تصمیم کاربر برای یک prompt/جلسه‌ی مستقل queue شد — RULES.md ۶ «hard limit دیف»).
 * project_dual_image_height دیگر Honest Gap نیست — با پیاده‌سازی «الگو» واقعی شد (تست جدا بالاتر).
 */
test('project category/tag slug+title remain documented Honest Gaps with zero effect on the site (queued as a separate feature)', function () {
    pasActingAdmin($this);
    pasCreatePublishedProjects(1);

    Setting::set('bootstrap_theme_project_category_slug', 'zzqqcatslug');
    Setting::set('bootstrap_theme_project_category_title', 'zzqqcattitle');
    Setting::set('bootstrap_theme_project_tag_slug', 'zzqqtagslug');
    Setting::set('bootstrap_theme_project_tag_title', 'zzqqtagtitle');
    $html = $this->get('/projects')->assertOk()->getContent();

    expect($html)->not->toContain('zzqqcatslug')->not->toContain('zzqqcattitle')->not->toContain('zzqqtagslug')->not->toContain('zzqqtagtitle');
});

/** مرز دقیق سرور برای ۳ فیلد جدید «نوع عنوان» (پاریتی با وبلاگ). */
test('title_image/title_shortcode/title_page accept their exact server limit and reject one char more', function () {
    pasActingAdmin($this);
    $limits = ['project_title_image' => 60000, 'project_title_shortcode' => 20000, 'project_title_page' => 20];
    foreach ($limits as $field => $limit) {
        $this->postJson('/admin/themes/bootstrap-classic/customizer', pasBase() + [$field => str_repeat('۱', $limit)])->assertOk();
        $this->postJson('/admin/themes/bootstrap-classic/customizer', pasBase() + [$field => str_repeat('۱', $limit + 1)])
            ->assertStatus(422)->assertJsonValidationErrors([$field]);
    }
});

/** آپلود «تصویر دلخواه» فایل واقعی ذخیره می‌کند (نه data-URI) — عیناً الگوی «وبلاگ ‹ تنظیمات بایگانی». */
test('the custom title image upload stores a real scaled file, and an old data-URI value still renders', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    pasCreatePublishedProjects(1);
    $upload = '/admin/themes/bootstrap-classic/customizer/project-title-image';
    $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('t.png', 10, 10)])->assertRedirect();
    pasActingAdmin($this);

    $url = $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('t.png', 3000, 1000)], ['Accept' => 'application/json'])->assertOk()->json('url');
    expect($url)->toStartWith('/uploads/branding/project_title_');
    [$w] = getimagesize(real_public_path($url));
    expect($w)->toBe(\App\Support\ProjectArchiveSettings::IMAGE_MAX_SIDE);
    @unlink(real_public_path($url));
    $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->create('x.txt', 1)], ['Accept' => 'application/json'])->assertStatus(422);

    Setting::set('bootstrap_theme_project_title_type', 'custom-image');
    Setting::set('bootstrap_theme_project_title_image', 'data:image/png;base64,AAAA');
    expect($this->get('/projects')->assertOk()->getContent())->toContain('<img src="data:image/png;base64,AAAA" alt="" class="img-fluid w-100 rounded">');
    Setting::set('bootstrap_theme_project_title_type', 'default');
    Setting::set('bootstrap_theme_project_title_image', '');
});

/** «نوع عنوان» پروژه‌ها جای نوار سراسری می‌نشیند — عیناً الگوی وبلاگ (Xtra)، فقط روی /projects. */
test('project title_type overrides the global title bar on the project archive only', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    pasCreatePublishedProjects(1);
    $bar = fn (string $html) => preg_match('~<div id="bsTitleBar" class="[^"]*"[^>]*\shidden~', $html) ? 'hidden' : 'shown';

    Setting::set('bootstrap_theme_title_breadcrumb_type', 'title-breadcrumb');
    expect($bar($this->get('/projects')->assertOk()->getContent()))->toBe('shown');

    Setting::set('bootstrap_theme_project_title_type', 'disabled');
    expect($bar($this->get('/projects')->assertOk()->getContent()))->toBe('hidden');
    expect($bar($this->get('/blog')->assertOk()->getContent()))->toBe('shown');

    Setting::set('bootstrap_theme_project_title_type', 'default');
    Setting::set('bootstrap_theme_title_breadcrumb_type', 'default');
});

/**
 * ✅ فیچر واقعی شد («چک نهایی» کل بخش سفارشی‌سازی ۲۰۲۶-۱۰-۲۰ — تصمیم صریح کاربر: «توگل مشابه وبلاگ
 * اضافه شود»). پنل «پروژه‌ها ‹ تنظیمات بایگانی» توگل «توضیحات بعدی» وبلاگ (BlogArchiveSettings::descriptionAfter)
 * را نداشت؛ توضیح همیشه بالای لیست رندر می‌شد. عیناً منطق BlogArchiveSettings پورت شد.
 */
test('description_after moves the archive description from before to after the grid+pagination', function () {
    pasActingAdmin($this);
    pasCreatePublishedProjects(1);
    Setting::set('bootstrap_theme_project_archive_description', 'توضیح جابه‌جاشونده');

    Setting::set('bootstrap_theme_project_archive_description_after', '0');
    $before = $this->get('/projects')->assertOk()->getContent();
    expect(substr_count($before, 'id="bsProjDesc"'))->toBe(1)
        ->and(strpos($before, 'توضیح جابه‌جاشونده'))->toBeLessThan(strpos($before, 'id="bsProjGrid"'))
        ->and($before)->toMatch('/class="text-muted mb-4 bs-proj-desc" id="bsProjDesc"/');

    Setting::set('bootstrap_theme_project_archive_description_after', '1');
    $after = $this->get('/projects')->assertOk()->getContent();
    expect(substr_count($after, 'id="bsProjDesc"'))->toBe(1)
        ->and(strpos($after, 'توضیح جابه‌جاشونده'))->toBeGreaterThan(strpos($after, 'id="bsProjGrid"'))
        ->and($after)->toMatch('/class="text-muted mt-4 mb-0 bs-proj-desc" id="bsProjDesc"/');

    Setting::set('bootstrap_theme_project_archive_description_after', '0');
});

/**
 * 🐛 رفع شد («چک نهایی» ۲۰۲۶-۱۰-۲۰): قانون سرور `project_orderby` از BLOG_SEARCH_SORT_BY_OPTIONS
 * (مشترک با «وبلاگ ‹ صفحه جستجو») بازاستفاده می‌شد که شامل «menu_order» نیست — یعنی انتخاب «ترتیب منو»
 * (گزینه‌ای که خودِ دراپ‌داون این پنل و ProjectArchiveSettings::orderedQuery() از آن پشتیبانی می‌کنند) کل
 * «انتشار» را ۴۲۲ می‌کرد. همچنین «دیدگاه‌ها» (comments) در دراپ‌داون بود ولی مدل Project رابطه‌ی دیدگاه
 * ندارد ⇒ خاموش به ترتیب پیش‌فرض می‌افتاد؛ گزینه از دراپ‌داون و قانون سرور حذف شد.
 */
test('project_orderby now accepts menu_order (previously 422) and no longer accepts the dead comments option', function () {
    pasActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', pasBase() + ['project_orderby' => 'menu_order'])
        ->assertOk();
    expect(Setting::get('bootstrap_theme_project_orderby'))->toBe('menu_order');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', pasBase() + ['project_orderby' => 'comments'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['project_orderby']);

    expect(str_contains(
        file_get_contents(resource_path('views/admin/themes/bootstrap-customizer/project-archive-settings.blade.php')),
        'دیدگاه ها'
    ))->toBeFalse();

    Setting::set('bootstrap_theme_project_orderby', 'default');
});

/**
 * 🐛 رفع شد («چک نهایی» ۲۰۲۶-۱۰-۲۰): صفحه‌ی قدیمی و یتیم `/admin/themes/customize-bootstrap`
 * (BootstrapThemeCustomizerController) هیچ لینک UI نداشت اما مستقیماً و بدون پیش‌نمایش/dirty-tracking
 * همان دو کلید رنگِ پنل اصلی («عمومی ‹ رنگ‌ها») را می‌نوشت — ریسک رونویسی بی‌صدای رنگ واقعی سایت. حذف
 * کامل شد (route + کنترلر + ویو).
 */
test('the orphaned legacy customize-bootstrap route no longer exists', function () {
    pasActingAdmin($this);
    expect(\Illuminate\Support\Facades\Route::has('admin.themes.customize.bootstrap'))->toBeFalse();
    $this->get('/admin/themes/customize-bootstrap')->assertNotFound();
});
