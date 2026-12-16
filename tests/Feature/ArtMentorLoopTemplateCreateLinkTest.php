<?php

use Illuminate\Support\Facades\Process;

/**
 * «یک الگو ایجاد کنید» (شبکه/چرخ و فلک حلقه) الگوی تازه را همان لحظه به همان کانتینر وصل می‌کند — ۲۰۲۶-۱۲-۰۹.
 *
 * باگ (گزارش کاربر روی ویندوز، ضمن ساختن «فیلتر طبقه‌بندی» با ویرایشگر): الگو ساخته می‌شد و ویرایشگرش باز می‌شد، ولی
 * templatePageId شبکه هرگز تنظیم نمی‌شد ⇒ بعد از انتشار الگو و برگشت، شبکه باز «هنوز الگویی … انتخاب نشده است» می‌گفت.
 */

/**
 * متد createLoopTemplate را عیناً از سورس pagebuilder.js بیرون می‌کشد و در node با fetch/prompt/location ساختگی اجرا می‌کند.
 *
 * @param  bool  $saveOk  نتیجه‌ی save() ساختگی
 * @param  bool  $savingFirst  یک ذخیره‌ی دیگر هنگام کلیک در جریان است
 * @return array{loopGrid: array, href: string|null, calls: array}
 */
function amRunCreateLoopTemplate(bool $saveOk, bool $savingFirst = false): array
{
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    expect(preg_match('/\n        async createLoopTemplate\(container\) \{.*?\n        \},\n/s', $src, $m))->toBe(1);
    $method = rtrim(trim($m[0]), ',');
    $js = <<<'JS'
const calls = [];
const location = { pathname: '/builder/124', href: null };
globalThis.window = { prompt: () => '  کارت نوشته  ', location };
globalThis.fetch = async (url, opt) => { calls.push('create'); return { ok: true, json: async () => ({ success: true, id: 77, title: 'کارت نوشته', editUrl: '/builder/77' }) }; };
const container = { loopGrid: { source: 'posts', templatePageId: null, templateName: '' } };
const o = {
    csrf: 't', isDirty: false, isSaving: __SAVING__,
    loopGridTemplateSource: () => 'posts',
    showToast: (m) => calls.push('toast'),
    async save() { calls.push('save:' + container.loopGrid.templatePageId); if (__SAVE_OK__) this.isDirty = false; },
    __METHOD__,
};
if (o.isSaving) setTimeout(() => { calls.push('other-save-done'); o.isSaving = false; }, 150);
o.createLoopTemplate(container).then(() => process.stdout.write(JSON.stringify({ loopGrid: container.loopGrid, href: location.href, calls })));
JS;
    $js = str_replace(['__SAVING__', '__SAVE_OK__', '__METHOD__'], [$savingFirst ? 'true' : 'false', $saveOk ? 'true' : 'false', $method], $js);
    $res = Process::run(['node', '-e', $js]);
    expect($res->successful())->toBeTrue($res->errorOutput());

    return json_decode($res->output(), true);
}

test('a template created from the loop grid panel is linked to that grid and saved before leaving', function () {
    $r = amRunCreateLoopTemplate(saveOk: true);

    expect($r['loopGrid']['templatePageId'])->toBe(77)
        ->and($r['loopGrid']['templateName'])->toBe('کارت نوشته')
        // ذخیره بعد از وصل‌شدن (نه قبلش) و بعد رفتن به ویرایشگر الگو با بازگشت به همین برگه
        ->and($r['calls'])->toBe(['create', 'save:77'])
        ->and($r['href'])->toBe('/builder/77?return_to=%2Fbuilder%2F124');
});

test('a save already in flight is awaited, and a refused save keeps the editor open', function () {
    $r = amRunCreateLoopTemplate(saveOk: true, savingFirst: true);
    expect($r['calls'])->toBe(['create', 'other-save-done', 'save:77'])
        ->and($r['href'])->toBe('/builder/77?return_to=%2Fbuilder%2F124');

    $refused = amRunCreateLoopTemplate(saveOk: false);
    expect($refused['loopGrid']['templatePageId'])->toBe(77)
        ->and($refused['href'])->toBeNull();
});
