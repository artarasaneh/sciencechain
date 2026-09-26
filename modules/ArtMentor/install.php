<?php

/**
 * نصب‌کننده‌ی مستقل ماژول ArtMentor برای پروژه‌های مقصد (نسخه‌های دیگر همین پروژه)
 *
 * چرا این فایل به‌جای یک Artisan Command معمولی است:
 * تا وقتی ماژول در جدول `modules` رکورد «فعال» نداشته باشد،
 * ModuleManager::loadActive() هرگز ArtMentorServiceProvider را ثبت نمی‌کند —
 * یعنی هیچ Artisan Command داخل خودِ ماژول (مثل SeedHeaderBuilder) در همین
 * اولین اجرا قابل‌فراخوانی نیست (مشکل مرغ‌وتخم‌مرغ). این اسکریپت با بوت
 * مستقیم و دستیِ کرنل لاراول، این مشکل را دور می‌زند.
 *
 * استفاده (از ریشه‌ی پروژه‌ی مقصد، بعد از اکسترکت‌کردن زیپ):
 *     php modules/ArtMentor/install.php
 *
 * این اسکریپت idempotent است — اجرای دوباره‌اش خطا/آسیب ایجاد نمی‌کند.
 */

$projectRoot = realpath(__DIR__ . '/../..');
if ($projectRoot === false || !is_file($projectRoot . '/artisan')) {
    fwrite(STDERR, "❌ این اسکریپت باید داخل ساختار «modules/ArtMentor/install.php» یک پروژه‌ی لاراول باشد.\n");
    exit(1);
}

require $projectRoot . '/vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require $projectRoot . '/bootstrap/app.php';

/** @var \Illuminate\Contracts\Console\Kernel $kernel */
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

function step(string $label, callable $fn): void
{
    echo "→ {$label} ... ";
    try {
        $result = $fn();
        echo ($result === false ? 'رد شد (از قبل موجود بود)' : 'انجام شد') . "\n";
    } catch (\Throwable $e) {
        echo "❌ خطا\n";
        fwrite(STDERR, '   ' . $e->getMessage() . "\n");
        exit(1);
    }
}

// ------------------------------------------------------------------
// ۱) کپی فایل‌های استاتیک (TinyMCE self-hosted + انیمیشن‌های builder)
// ------------------------------------------------------------------

function copyRecursive(string $src, string $dst): void
{
    if (!is_dir($src)) {
        return;
    }
    if (!is_dir($dst)) {
        mkdir($dst, 0755, true);
    }
    foreach (scandir($src) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $srcPath = $src . '/' . $item;
        $dstPath = $dst . '/' . $item;
        if (is_dir($srcPath)) {
            copyRecursive($srcPath, $dstPath);
        } else {
            copy($srcPath, $dstPath);
        }
    }
}

$distAssets = $projectRoot . '/_artmentor_dist_assets';

step('کپی TinyMCE به public/tinymce', function () use ($distAssets, $projectRoot) {
    $src = $distAssets . '/tinymce';
    $dst = $projectRoot . '/public/tinymce';
    if (!is_dir($src)) {
        return false;
    }
    copyRecursive($src, $dst);
});

step('کپی builder-animations.css به public/css/', function () use ($distAssets, $projectRoot) {
    $src = $distAssets . '/builder-animations.css';
    $dst = $projectRoot . '/public/css/builder-animations.css';
    if (!is_file($src)) {
        return false;
    }
    if (!is_dir(dirname($dst))) {
        mkdir(dirname($dst), 0755, true);
    }
    copy($src, $dst);
});

// ------------------------------------------------------------------
// ۲) الحاق وابستگی‌های npm به package.json (فقط کلیدهای غایب اضافه می‌شوند)
// ------------------------------------------------------------------

$requiredNpmDeps = [
    '@fontsource/inter'            => '^5.3.0',
    '@fontsource/lato'             => '^5.3.0',
    '@fontsource/montserrat'       => '^5.3.0',
    '@fontsource/open-sans'        => '^5.3.0',
    '@fontsource/playfair-display' => '^5.3.0',
    '@fontsource/poppins'          => '^5.3.0',
    '@fontsource/roboto'           => '^5.3.0',
    '@fontsource/vazirmatn'        => '^5.3.0',
    '@fortawesome/fontawesome-free' => '^7.3.0',
    '@mdi/font'                    => '^7.4.47',
    '@mdi/js'                      => '^7.4.47',
    '@tabler/icons-webfont'        => '^3.46.0',
    'codemirror'                   => '^5.65.21',
    'interactjs'                   => '1.10.27',
    'sortablejs'                   => '^1.15.7',
    'tinymce'                      => '^8.8.2',
    'tsparticles'                  => '2.12.0',
    'tsparticles-engine'           => '2.12.0',
];

step('الحاق وابستگی‌های npm به package.json', function () use ($projectRoot, $requiredNpmDeps) {
    $path = $projectRoot . '/package.json';
    if (!is_file($path)) {
        throw new \RuntimeException('package.json در ریشه‌ی پروژه پیدا نشد.');
    }
    $json = json_decode(file_get_contents($path), true);
    if (!is_array($json)) {
        throw new \RuntimeException('package.json معتبر نیست.');
    }
    $json['dependencies'] = $json['dependencies'] ?? [];
    $added = false;
    foreach ($requiredNpmDeps as $pkg => $version) {
        if (!array_key_exists($pkg, $json['dependencies'])) {
            $json['dependencies'][$pkg] = $version;
            $added = true;
        }
    }
    if (!$added) {
        return false;
    }
    file_put_contents(
        $path,
        json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
    );
});

// ------------------------------------------------------------------
// ۳) اضافه‌کردن مسیر pagebuilder.js به vite.config.js (اگر از قبل نیست)
// ------------------------------------------------------------------

step('افزودن pagebuilder.js به vite.config.js', function () use ($projectRoot) {
    $path = $projectRoot . '/vite.config.js';
    if (!is_file($path)) {
        throw new \RuntimeException('vite.config.js در ریشه‌ی پروژه پیدا نشد.');
    }
    $content = file_get_contents($path);
    $needle = 'modules/ArtMentor/Resources/js/pagebuilder.js';
    if (str_contains($content, $needle)) {
        return false;
    }
    // درج قبل از اولین `]` بعد از `input:` — با یک ورودی جدید، هم‌تراز با بقیه
    $pattern = '/(input\s*:\s*\[)([^\]]*)(\])/s';
    if (!preg_match($pattern, $content)) {
        throw new \RuntimeException(
            "آرایه‌ی input در vite.config.js با الگوی مورد انتظار پیدا نشد — "
            . "لطفاً این خط را دستی به آرایه‌ی input اضافه کنید:\n"
            . "    'modules/ArtMentor/Resources/js/pagebuilder.js',"
        );
    }
    $newContent = preg_replace_callback($pattern, function ($m) use ($needle) {
        $inner = rtrim($m[2]);
        $sep = ($inner !== '' && !str_ends_with($inner, ',')) ? ",\n" : "\n";
        if ($inner === '') {
            $sep = "\n";
        }
        return $m[1] . $inner . $sep . "                '{$needle}',\n            " . $m[3];
    }, $content, 1);
    file_put_contents($path, $newContent);
});

// ------------------------------------------------------------------
// ۴) نصب و فعال‌سازی واقعی ماژول (رکورد DB + اجرای مایگریشن‌ها)
// ------------------------------------------------------------------

step('نصب ماژول (اجرای مایگریشن‌های ArtMentor)', function () use ($app) {
    /** @var \App\Modules\ModuleManager $manager */
    $manager = $app->make(\App\Modules\ModuleManager::class);
    $manager->install('art-mentor');
});

step('فعال‌سازی ماژول', function () use ($app) {
    /** @var \App\Modules\ModuleManager $manager */
    $manager = $app->make(\App\Modules\ModuleManager::class);
    $manager->activate('art-mentor');
});

echo "\n✅ نصب ArtMentor کامل شد.\n\n";
echo "قدم آخر (دستی، خارج از این اسکریپت):\n";
echo "    npm install && npm run build\n\n";
echo "بعد از آن، ماژول از /admin/modules قابل مشاهده و ArtMentor کاملاً فعال است.\n";
echo "پوشه‌ی _artmentor_dist_assets/ در ریشه‌ی پروژه دیگر لازم نیست و قابل حذف است.\n";
