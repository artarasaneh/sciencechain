<?php

use App\Support\SocialLabels;

/**
 * دسترس‌پذیری آیکون‌های اجتماعی (۲۰۲۶-۱۱-۱۵).
 *
 * اسکن ۵ صفحه‌ی سایت زنده (خانه، /seo-site، یک نوشته، /blog، /contact-us) روی **هر پنج
 * صفحه** همان ۷ پیوند را «بدون نام قابل‌تشخیص» گزارش کرد: آیکون‌های شبکه‌های اجتماعی
 * پاورقی، که مارک‌آپشان فقط یک <i> بود ⇒ صفحه‌خوان فقط «پیوند» می‌گفت. قاعده‌ی axe
 * با شدت «serious» و امتیاز Accessibility سایت ۸۸.
 *
 * سه مصرف‌کننده‌ی نام، همه از یک منبع (`SocialLabels`): ویجت آرت‌منتور، المان نوارها
 * (`app/helpers.php`) و آیکون‌های اشتراک‌گذاری نوشته.
 */
test('every platform of the ArtMentor widget has a Persian label', function () {
    // عیناً نقشه‌ی $iconMap ویجت social-icons
    foreach (['instagram', 'telegram', 'whatsapp', 'twitter', 'facebook', 'linkedin', 'youtube', 'github'] as $p) {
        expect(SocialLabels::for($p))
            ->not->toBe(SocialLabels::FALLBACK)
            ->and(SocialLabels::for($p))->not->toBe('');
    }
    expect(SocialLabels::for('instagram'))->toBe('اینستاگرام');
    expect(SocialLabels::for('github'))->toBe('گیت‌هاب');
});

test('an unknown or empty platform still gets something to announce', function () {
    foreach (['', null, 'mastodon', 'بی‌ربط'] as $p) {
        expect(SocialLabels::for($p))->toBe(SocialLabels::FALLBACK)->not->toBe('');
    }
});

test('the label can be derived from a Font Awesome class, including shape suffixes', function () {
    expect(SocialLabels::forIcon('fa-brands fa-facebook-f'))->toBe('فیسبوک');
    expect(SocialLabels::forIcon('fa-brands fa-linkedin-in'))->toBe('لینکدین');
    expect(SocialLabels::forIcon('fa-brands fa-x-twitter'))->toBe('توییتر');
    expect(SocialLabels::forIcon('fa-brands fa-reddit-alien'))->toBe('ردیت');
    expect(SocialLabels::forIcon('fa-brands fa-instagram'))->toBe('اینستاگرام');
    // آیکون غیر‌اجتماعی نباید اشتباهی به یک پلتفرم نسبت داده شود
    expect(SocialLabels::forIcon('fa-solid fa-envelope'))->toBe(SocialLabels::FALLBACK);
    expect(SocialLabels::forIcon(''))->toBe(SocialLabels::FALLBACK);
    expect(SocialLabels::forIcon(null))->toBe(SocialLabels::FALLBACK);
});

test('a class merely containing the letter x is not mistaken for twitter', function () {
    expect(SocialLabels::forIcon('fa-solid fa-xmark'))->toBe(SocialLabels::FALLBACK);
    expect(SocialLabels::forIcon('fa-solid fa-box'))->toBe(SocialLabels::FALLBACK);
});

test('the widget renderer labels the link and hides the icon from screen readers', function () {
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));

    expect($src)
        ->toContain('$aria = \App\Support\SocialLabels::for($platform);')
        ->toContain('aria-label=\\"" . htmlspecialchars($aria) . "\\"')
        ->toContain('<i class=\\"{$faIcon}\\" aria-hidden=\\"true\\"');
});

test('the header/footer bar element never renders a nameless social link', function () {
    $src = file_get_contents(base_path('app/helpers.php'));

    // با «متن راهنما»ی خالی هم نام از کلاس آیکون می‌آید
    expect($src)
        ->toContain('\App\Support\SocialLabels::forIcon($n[\'icon\'] ?? \'\')')
        ->toContain('aria-label="\' . e($nAria) . \'"');
    // دکمه‌ی بازکننده‌ی حالت آبشاری هم نام دارد
    expect($src)->toContain('aria-label="شبکه‌های اجتماعی"');
});

test('the post share icons carry an explicit aria-label beside the title', function () {
    $src = file_get_contents(resource_path('themes/bootstrap-classic/views/frontend/partials/_share_icons.blade.php'));

    expect(substr_count($src, 'aria-label="{{ $bsShMap[$k][3] }}"'))->toBe(2);
    expect(substr_count($src, 'aria-hidden="true"'))->toBe(2);
});

test('the icon-box widget names its link from the icon, else from the destination host', function () {
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));

    expect($src)
        // آیکون شناخته‌شده ⇒ نام فارسی
        ->toContain('$iconAria = \App\Support\SocialLabels::forIcon($iconClass);')
        // آیکون ناشناس ⇒ دامنه‌ی مقصد (نام واقعی، نه متن ساختگی)
        ->toContain("parse_url(\$iconLink, PHP_URL_HOST)")
        // aria-label دستیِ ادمین در «خصوصیات سفارشی» بازنویسی/تکرار نمی‌شود
        ->toContain("preg_match('/\\baria-label\\s*=/i', \$iconExtraAttrs)")
        // آیکون از دید صفحه‌خوان پنهان است
        ->toContain('<i class=\\"{$iconClass}\\" aria-hidden=\\"true\\"');
});

test('a widget with no link stays a plain div and needs no label', function () {
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));

    // نام فقط داخل شاخه‌ی لینک‌دار ساخته می‌شود
    $linkBranch = substr($src, strpos($src, "if (\$iconLink !== '') {"));
    expect(substr($linkBranch, 0, strpos($linkBranch, '} else {')))->toContain('$iconAria');
});
