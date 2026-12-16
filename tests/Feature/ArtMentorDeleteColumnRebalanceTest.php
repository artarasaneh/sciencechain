<?php

use Illuminate\Support\Facades\Process;

/**
 * حذف یک ستون از ردیفِ ستون‌های هم‌عرض ⇒ ستون‌های باقی‌مانده تمام عرض را مساوی پر می‌کنند — ۲۰۲۶-۱۲-۰۹.
 *
 * باگ: رندر PHP (سایت و کانواس نسخه‌ی ۲) layout.flexGrow را نمی‌شناسد و عرض درصدی را عیناً می‌نویسد؛ پس بعد از حذف
 * یکی از سه ستونِ ۳۳٪، جای ستون حذف‌شده روی صفحه خالی می‌ماند. «تکثیر» (duplicateContainer) از قبل عرض‌ها را دوباره
 * تقسیم می‌کرد، «حذف» (هم دکمه‌ی گره، هم منوی راست‌کلیک) نه. حالا هر دو مسیر حذف equalColumnsRow/spreadEqualColumns دارند.
 */

/** @return string سورس pagebuilder.js */
function amColsSource(): string
{
    return file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
}

/**
 * دو متد equalColumnsRow و spreadEqualColumns را عیناً از سورس بیرون می‌کشد و در node روی یک ردیف نمونه اجرا می‌کند.
 *
 * @param  array  $row  ردیف (کانتینر) با فرزندان
 * @param  string  $expr  عبارت JS روی o (متدها) و row
 * @return array{r: mixed, row: array}
 */
function amRunCols(array $row, string $expr): array
{
    expect(preg_match('/\n        equalColumnsRow\(row\) \{.*?\n        removeFromList\(/s', amColsSource(), $m))->toBe(1);
    $methods = substr($m[0], 0, -strlen('removeFromList('));
    $js = 'const o = {' . $methods . '}; const row = ' . json_encode($row) . '; const r = (' . $expr . ');'
        . ' process.stdout.write(JSON.stringify({ r: r === undefined ? null : r, row }));';
    $res = Process::run(['node', '-e', $js]);
    expect($res->successful())->toBeTrue($res->errorOutput());

    return json_decode($res->output(), true);
}

/**
 * ردیف فلکس با ستون‌هایی به این عرض‌ها (درصد).
 *
 * @param  array<int, float|int>  $widths
 * @param  array  $layout  layout خود ردیف
 * @return array
 */
function amRow(array $widths, array $layout = ['direction' => 'row']): array
{
    return ['id' => 'row', 'type' => 'container', 'layout' => $layout, 'children' => array_map(
        fn ($w, $i) => ['id' => 'c' . $i, 'type' => 'container', 'layout' => ['width' => ['value' => $w, 'unit' => '%']], 'children' => []],
        $widths, array_keys($widths)
    )];
}

test('equal percentage columns that fill the row are recognised, anything else is left alone', function () {
    $is = fn (array $row) => amRunCols($row, 'o.equalColumnsRow(row)')['r'];

    expect($is(amRow([33.33, 33.33, 33.34])))->toBeTrue()
        ->and($is(amRow([50, 50])))->toBeTrue()
        ->and($is(amRow([25, 25, 25, 25])))->toBeTrue()
        // ساختار آماده‌ی ردیف بدون جهت صریح ⇒ ردیف
        ->and($is(amRow([50, 50], [])))->toBeTrue()
        // عرض دستی نابرابر، ستونی (عمودی)، شبکه، تک‌ستون، پیکسل ⇒ دست نمی‌خورد
        ->and($is(amRow([30, 70])))->toBeFalse()
        ->and($is(amRow([50, 50], ['direction' => 'column'])))->toBeFalse()
        ->and($is(amRow([50, 50], ['direction' => 'row', 'containerType' => 'grid'])))->toBeFalse()
        ->and($is(amRow([100])))->toBeFalse()
        ->and($is(array_replace_recursive(amRow([50, 50]), ['children' => [['layout' => ['width' => ['unit' => 'px']]]]])))->toBeFalse();
});

test('remaining columns are spread evenly to 100% and widgets in the row are untouched', function () {
    // ۳ ستون ⇒ یکی حذف شد ⇒ دو ستونِ ۳۳٪ باقی‌مانده
    $two = amRunCols(amRow([33.33, 33.34]), 'o.spreadEqualColumns(row)')['row']['children'];
    expect(array_column(array_column(array_column($two, 'layout'), 'width'), 'value'))->toBe([50, 50])
        ->and(array_column(array_column($two, 'layout'), 'flexGrow'))->toBe([true, true]);

    // دو ستون ⇒ یکی حذف شد ⇒ تنها ستون تمام عرض
    $one = amRunCols(amRow([50]), 'o.spreadEqualColumns(row)')['row']['children'];
    expect($one[0]['layout']['width'])->toBe(['value' => 100, 'unit' => '%']);

    // ۵ ستون ⇒ ۲۰٪، جمع دقیقاً ۱۰۰؛ ویجت داخل ردیف بی‌تغییر
    $row = amRow([16.66, 16.66, 16.66, 16.66, 16.66]);
    $row['children'][] = ['id' => 'w', 'type' => 'widget', 'layout' => ['width' => ['value' => 7, 'unit' => '%']]];
    $five = amRunCols($row, 'o.spreadEqualColumns(row)')['row']['children'];
    $vals = array_map(fn ($c) => $c['layout']['width']['value'], array_slice($five, 0, 5));
    expect(array_sum($vals))->toEqual(100)
        ->and($vals)->toEqual([20, 20, 20, 20, 20])
        ->and($five[5]['layout']['width']['value'])->toBe(7);
});

test('both delete paths (node toolbar and right-click menu) rebalance the parent row', function () {
    $src = amColsSource();

    foreach (['deleteContainer(id) {', 'ctxDeleteContainer() {'] as $fn) {
        $start = strpos($src, "\n        " . $fn);
        expect($start)->not->toBeFalse();
        $body = substr($src, $start, strpos($src, "\n        },", $start) - $start);
        $check = strpos($body, 'this.equalColumnsRow(parent)');
        $remove = strpos($body, 'this.removeFromList(id, this.config.containers)');
        $spread = strpos($body, 'this.spreadEqualColumns(eqRow)');
        // سنجش قبل از حذف (وقتی ستون حذف‌شده هنوز در جمع ۱۰۰٪ است)، تقسیم بعد از آن
        expect($check)->not->toBeFalse()
            ->and($remove)->toBeGreaterThan($check)
            ->and($spread)->toBeGreaterThan($remove);
    }
});
