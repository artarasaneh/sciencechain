<?php

/*
 * ثبت و فعال‌سازی قالب «ساینس‌چین» (resources/themes/sciencechain) روی یک نصب ArtaCMS.
 *
 *   php docs/site/theme/activate-theme.php                 ثبت/به‌روزرسانی ردیف قالب + فعال‌سازی + منوی اصلی (فقط اگر نیست)
 *   php docs/site/theme/activate-theme.php --replace-menu  منوی اصلی را هر چه هست با چهار پیوند سایت قبلی جایگزین می‌کند
 *   php docs/site/theme/activate-theme.php --blog-per-page=20  تعداد نوشته در هر صفحه‌ی بایگانی وبلاگ را هر چه هست N می‌کند (۱ تا ۵۰)
 *   php docs/site/theme/activate-theme.php --install-footer  نصب طرح فوتر آرت‌منتور اگر فوتر موجود خالی است
 *   php docs/site/theme/activate-theme.php --deactivate    برگشت به bootstrap-classic (ردیف قالب و منو دست نمی‌خورند)
 *
 * چرا اسکریپت: پنل «قالب‌ها» فقط ردیف‌های جدول themes را نشان می‌دهد و theme.json را خودش پیدا نمی‌کند.
 * بعد از یک‌بار اجرا، جابه‌جایی بین قالب‌ها از همان پنل هم ممکن است.
 * هیچ داده‌ای پاک نمی‌شود؛ تنها نوشتن‌ها: ردیف themes این قالب، is_active قالب‌ها، منوی main_menu
 * (وقتی نیست، یا وقتی هنوز همان پیش‌فرض دست‌نخورده‌ی MenuSeeder است، یا با --replace-menu)، و تنظیم
 * «وبلاگ ‹ تنظیمات بایگانی ‹ تعداد پست‌ها» = ۲۰ (وقتی تنظیم نشده یا هنوز پیش‌فرض ۴ هسته است، یا با --blog-per-page=N).
 */

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Theme;
use App\Services\MenuService;
use App\Services\ThemeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

$args = array_slice($argv, 1);
$themes = app(ThemeService::class);
$say = fn (string $line) => fwrite(STDOUT, $line . PHP_EOL);

if (in_array('--deactivate', $args, true)) {
    $themes->baseTheme(); // ردیف bootstrap-classic اگر نبود ساخته می‌شود
    $themes->activate(ThemeService::BASE_THEME);
    Artisan::call('view:clear');
    $say('قالب فعال: ' . ThemeService::BASE_THEME);
    exit(0);
}

$manifestPath = $root . '/resources/themes/sciencechain/theme.json';
$manifest = json_decode((string) @file_get_contents($manifestPath), true);
if (! is_array($manifest) || ($manifest['slug'] ?? '') !== 'sciencechain') {
    fwrite(STDERR, "theme.json پیدا نشد یا خراب است: {$manifestPath}" . PHP_EOL);
    exit(1);
}

$themes->baseTheme();
$theme = Theme::updateOrCreate(
    ['slug' => 'sciencechain'],
    [
        'name'        => $manifest['name'] ?? 'sciencechain',
        'description' => $manifest['description'] ?? null,
        'version'     => $manifest['version'] ?? null,
        'author'      => $manifest['author'] ?? null,
    ]
);
$themes->activate($theme->slug);
$say("قالب فعال: {$theme->slug} (نسخه‌ی {$theme->version})");

// منوی اصلی: چهار پیوند سایت قبلی با نشانی‌های سایت جدید
$catalog = Route::has('academy.catalog') ? route('academy.catalog', [], false) : '/classes';
$blog = Route::has('blog.index') ? route('blog.index', [], false) : '/blog';
$items = [
    ['label' => 'خانه', 'url' => '/', 'children' => []],
    ['label' => 'دوره ها', 'url' => $catalog, 'children' => []],
    ['label' => 'مدرسان', 'url' => '/#instructors', 'children' => []],
    ['label' => 'مقالات', 'url' => $blog, 'children' => []],
];
$seedDefault = [
    ['label' => 'خانه',       'url' => '/',        'children' => []],
    ['label' => 'فروشگاه',    'url' => '/shop',    'children' => []],
    ['label' => 'وبلاگ',      'url' => '/blog',    'children' => []],
    ['label' => 'درباره ما',  'url' => '/about',   'children' => []],
    ['label' => 'تماس با ما', 'url' => '/contact', 'children' => []],
];

$menu = Menu::where('location', 'main_menu')->first();
if ($menu === null) {
    Menu::create(['name' => 'منوی اصلی سایت', 'location' => 'main_menu', 'items' => $items]);
    $say('منوی اصلی ساخته شد: ' . implode('، ', array_column($items, 'label')));
} elseif (in_array('--replace-menu', $args, true) || ($menu->items ?? []) == $seedDefault) {
    $menu->update(['items' => $items]);
    $say('منوی اصلی جایگزین شد: ' . implode('، ', array_column($items, 'label')));
} else {
    $say('منوی اصلی از قبل تنظیم شده و دست نخورد (' . count($menu->items ?? []) . ' آیتم). برای جایگزینی: --replace-menu');
}
app(MenuService::class)->clearCache('main_menu');

// بایگانی وبلاگ/دسته/برچسب: ۲۰ نوشته در هر صفحه در شبکه‌ی چهارستونه (درخواست صاحب سایت ۲۰۲۶-۱۲-۰۹). همان کلیدی که
// کاستومایزر «وبلاگ ‹ تنظیمات بایگانی ‹ تعداد پست‌ها» می‌نویسد و BlogArchiveSettings::postsPerPage() می‌خواند؛ از پنل هم عوض می‌شود.
$perPageKey = 'bootstrap_theme_blog_archive_posts_per_page';
$perPageNow = Setting::get($perPageKey);
$perPageArg = null;
foreach ($args as $arg) {
    if (preg_match('/^--blog-per-page=(\d+)$/', $arg, $m)) {
        $perPageArg = max(1, min(50, (int) $m[1]));
    }
}
if ($perPageArg !== null || $perPageNow === null || (string) $perPageNow === '' || (int) $perPageNow === 4) {
    $perPage = $perPageArg ?? 20;
    Setting::set($perPageKey, (string) $perPage);
    $say("بایگانی وبلاگ: {$perPage} نوشته در هر صفحه" . ($perPageNow !== null && (string) $perPageNow !== '' ? " (پیش‌تر {$perPageNow})" : ''));
} else {
    $say("بایگانی وبلاگ از قبل {$perPageNow} نوشته در هر صفحه است و دست نخورد. برای عوض کردن: --blog-per-page=20");
}

if (in_array('--install-footer', $args, true)) {
    $footerConfig = json_decode(file_get_contents(__DIR__ . '/footer-artmentor.json'), true, flags: JSON_THROW_ON_ERROR);
    $footer = Page::firstOrNew(['slug' => '__footer__']);
    if (!empty($footer->config['containers'])) {
        $say('فوتر آرت‌منتور از قبل طراحی شده و دست نخورد.');
    } else {
        $footer->fill([
            'title' => 'پاورقی ساینس‌چین',
            'status' => 'published',
            'content' => '',
            'config' => $footerConfig,
        ])->save();
        $say('فوتر ساینس‌چین در آرت‌منتور نصب شد.');
    }

    if (!module_active('art-mentor')) {
        $say('برای نمایش فوتر، ماژول آرت‌منتور را فعال کنید.');
    }
}

Artisan::call('view:clear');

// چیزهایی که جلوی دیده‌شدن صفحه‌ی اول این قالب را می‌گیرند (فقط گزارش؛ چیزی عوض نمی‌شود)
$display = (string) Setting::get('bootstrap_theme_home_display', 'static-page');
$front = (string) Setting::get('bootstrap_theme_home_front_page', '');
if ($display === 'latest-posts') {
    $say('هشدار: «تنظیمات صفحه خانه» روی «آخرین نوشته‌ها» است؛ صفحه‌ی اول این قالب دیده نمی‌شود.');
} elseif (preg_match('/^page:\d+$/', $front)) {
    $say("هشدار: یک برگه به‌عنوان صفحه‌ی اول انتخاب شده ({$front})؛ اگر منتشرشده باشد جای صفحه‌ی اول این قالب را می‌گیرد.");
}
if (! module_active('shop')) {
    $say('هشدار: ماژول فروشگاه فعال نیست؛ صفحه‌ی اول از مسیر HomeController رندر نمی‌شود.');
}
if (! module_active('academy')) {
    $say('هشدار: ماژول Academy فعال نیست؛ فهرست دوره‌ها و «دسته بندی ها» خالی می‌مانند.');
}

$say('تمام. صفحه‌ی اول را تازه کنید.');
