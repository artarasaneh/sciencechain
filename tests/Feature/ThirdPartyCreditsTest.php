<?php

/**
 * ۲۰۲۶-۱۲-۰۸ — ممیزی مجوزها برای فروش در مارکت‌پلیس (ThemeForest/CodeCanyon).
 * MIT/OFL/CC BY/GPL همه شرط می‌کنند اعلان مجوز همراه هر نسخه‌ی توزیع‌شده برود؛ این تست‌ها جلوی
 * سه خطای تکرارشدنی را می‌گیرند: وابستگی تازه بدون ردیف در CREDITS.md، ارجاع به فایل مجوزی که
 * وجود ندارد، و جا ماندن اعلان‌ها از بسته‌ی انتشار (چون '*.md' و '*.txt' ریشه در release_exclude هستند).
 */

use App\Updater\UpdatePaths;

/**
 * متن CREDITS.md با حروف کوچک.
 *
 * @return string
 */
function creditsText(): string
{
    return strtolower((string) file_get_contents(base_path('CREDITS.md')));
}

test('every runtime npm and composer dependency is listed in CREDITS.md', function () {
    $package  = json_decode((string) file_get_contents(base_path('package.json')), true);
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);

    $names = array_merge(
        array_keys($package['dependencies'] ?? []),
        array_filter(array_keys($composer['require'] ?? []), fn ($n) => str_contains($n, '/')),
    );

    $credits = creditsText();
    $missing = array_values(array_filter($names, fn ($n) => ! str_contains($credits, strtolower($n))));

    expect($missing)->toBe([]);
});

test('every license file CREDITS.md points to exists', function () {
    preg_match_all('#`(licenses/[^`]+)`#', (string) file_get_contents(base_path('CREDITS.md')), $m);

    expect($m[1])->not->toBeEmpty();
    foreach (array_unique($m[1]) as $path) {
        expect(file_exists(base_path($path)))->toBeTrue("missing {$path}");
    }
});

test('license notices ship in release packages while unlicensed reference material stays out', function () {
    $exclude = (array) config('updater.release_exclude');
    $include = (array) config('updater.release_include');
    $ships   = fn (string $path) => ! UpdatePaths::matches($path, $exclude) || in_array($path, $include, true);

    expect($ships('CREDITS.md'))->toBeTrue()
        ->and($ships('LICENSE.txt'))->toBeTrue()
        ->and($ships('licenses/GPL-2.0.txt'))->toBeTrue()
        ->and($ships('licenses/font-vazirmatn.txt'))->toBeTrue()
        ->and($ships('public/tinymce/SOURCE-AND-LICENSE.txt'))->toBeTrue()
        ->and($ships('template/index.html'))->toBeFalse();
});

test('the product is not declared as MIT licensed', function () {
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);

    expect($composer['license'])->toBe('proprietary')
        ->and(file_get_contents(base_path('LICENSE.txt')))->toContain('proprietary');
});
