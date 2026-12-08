<?php

/**
 * آیکون‌های تب «المان‌ها»ی آرت‌منتور — نازک‌ترین وزن Tabler (۲۰۰، خط ۱ واحد) — ۲۰۲۶-۱۲-۰۸.
 *
 * override فقط روی `.pb-el-icon i.ti` اثر دارد؛ پس هر آیکون Font Awesome/MDI که بعداً در
 * این تب اضافه شود بی‌صدا دوباره ضخیم رندر می‌شود. این تست همین را قفل می‌کند.
 */

/**
 * محتوای ویوی ویرایشگر آرت‌منتور را برمی‌گرداند.
 */
function amPanelView(): string
{
    return file_get_contents(dirname(__DIR__, 2).'/modules/ArtMentor/Resources/views/index.blade.php');
}

/**
 * کلاس‌های `<i>` داخل هر `span.pb-el-icon` تب «المان‌ها» را برمی‌گرداند.
 *
 * @return array<int, string>
 */
function amPanelIconClasses(): array
{
    preg_match_all('/<span class="pb-el-icon[^"]*"><i class="([^"]+)"/', amPanelView(), $m);

    return $m[1];
}

test('every Elements-tab widget icon is a Tabler glyph, so the thin weight applies to it', function () {
    $classes = amPanelIconClasses();

    expect(count($classes))->toBeGreaterThan(60);
    foreach ($classes as $class) {
        expect($class)->toMatch('/^ti ti-[a-z0-9-]+$/');
    }
});

test('the Elements-tab icons are switched to the tabler-icons-200 font, scoped to the panel', function () {
    expect(amPanelView())->toContain(".pb-el-icon i.ti { font-family: 'tabler-icons-200' !important; }");

    $js = file_get_contents(dirname(__DIR__, 2).'/modules/ArtMentor/Resources/js/pagebuilder.js');
    expect($js)->toContain("import '@tabler/icons-webfont/dist/tabler-icons-200.css';");
});

test('every Elements-tab glyph exists in the installed Tabler 200 font', function () {
    $css = dirname(__DIR__, 2).'/node_modules/@tabler/icons-webfont/dist/tabler-icons-200.css';
    if (! is_file($css)) {
        $this->markTestSkipped('node_modules نصب نیست');
    }
    $font = file_get_contents($css);

    foreach (amPanelIconClasses() as $class) {
        $glyph = substr($class, strlen('ti '));
        expect(str_contains($font, ".{$glyph}:before"))->toBeTrue("آیکون {$glyph} در Tabler 200 نیست");
    }
});
