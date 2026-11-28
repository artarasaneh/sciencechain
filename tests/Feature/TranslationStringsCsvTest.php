<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Modules\Translation\Models\Language;
use Modules\Translation\Models\TranslationString;
use Modules\Translation\Support\AdminUiTranslator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * ورود/خروج CSV ترجمه‌ی رشته‌ها — ۲۰۲۶-۱۱-۲۸.
 *
 * هدف: سپردن ترجمه به مترجم بیرونی بدون دادن دسترسی پنل.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::flush();
});

function csvModuleOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'translation'],
        ['name' => 'چندزبانگی', 'status' => 'active', 'path' => 'modules/Translation', 'activated_at' => now()]
    );
    foreach (glob(base_path('modules/Translation/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(\App\Modules\ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    Locales::flush();
    TranslationLinks::flushMemo();
    Strings::flush();
    PageContext::flush();
    Translatable::flush();
    AdminUiTranslator::flush();
    Cache::flush();
}

function csvEnglish(): Language
{
    $lang = Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    return $lang;
}

function csvAdmin(): User
{
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

/** فایل CSV موقت با همان سرستون خروجی. */
function csvFile(array $rows, string $delimiter = ','): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'strcsv') . '.csv';
    $out = fopen($path, 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['group', 'key', 'original', 'translation'], $delimiter);
    foreach ($rows as $row) {
        fputcsv($out, $row, $delimiter);
    }
    fclose($out);

    return new UploadedFile($path, 'strings.csv', 'text/csv', null, true);
}

it('خروجی CSV سرستون و ترجمه‌ی تنظیمات را دارد', function () {
    csvModuleOn();
    csvEnglish();
    Setting::set('site_title', 'آرتا رسانه');
    Strings::put('en', TranslationString::GROUP_SETTING, 'site_title', 'Arta Rasaneh');

    $response = $this->actingAs(csvAdmin())
        ->get(route('admin.languages.strings.export', ['locale' => 'en']))->assertOk();

    $csv = $response->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->and($csv)->toContain('group,key,original,translation')
        ->and($csv)->toContain('setting,site_title')
        ->and($csv)->toContain('Arta Rasaneh')
        ->and($response->headers->get('content-type'))->toContain('text/csv');
});

it('خروجی زبان پیش‌فرض ۴۲۲ می‌دهد و زبان ناموجود ۴۰۴', function () {
    csvModuleOn();
    csvEnglish();
    $admin = csvAdmin();

    $this->actingAs($admin)->get(route('admin.languages.strings.export', ['locale' => 'fa']))->assertStatus(422);
    $this->actingAs($admin)->get(route('admin.languages.strings.export', ['locale' => 'de']))->assertNotFound();
});

it('ورود CSV ترجمه‌ی تنظیمات را ذخیره می‌کند', function () {
    csvModuleOn();
    csvEnglish();
    Setting::set('site_title', 'آرتا رسانه');

    $this->actingAs(csvAdmin())->post(route('admin.languages.strings.import'), [
        'locale' => 'en',
        'file'   => csvFile([['setting', 'site_title', 'آرتا رسانه', 'Arta Rasaneh']]),
    ])->assertRedirect(route('admin.languages.strings', ['locale' => 'en']));

    Strings::flush();
    expect(Strings::map('en', TranslationString::GROUP_SETTING)['site_title'] ?? null)->toBe('Arta Rasaneh');
});

it('کلید ناشناخته یا گروه نامعتبر نادیده گرفته و گزارش می‌شود', function () {
    csvModuleOn();
    csvEnglish();
    Setting::set('site_title', 'آرتا رسانه');

    $this->actingAs(csvAdmin())->post(route('admin.languages.strings.import'), [
        'locale' => 'en',
        'file'   => csvFile([
            ['setting', 'site_title', '', 'Arta Rasaneh'],
            ['setting', 'kelid_jaali', '', 'Junk'],
            ['hacker', 'site_title', '', 'Junk'],
        ]),
    ])->assertSessionHas('success', fn (string $m) => str_contains($m, '۲ ردیف نادیده گرفته شد')
        || str_contains($m, '2 ردیف نادیده گرفته شد'));

    Strings::flush();
    $map = Strings::map('en', TranslationString::GROUP_SETTING);

    expect($map['site_title'] ?? null)->toBe('Arta Rasaneh')
        ->and($map)->not->toHaveKey('kelid_jaali')
        ->and(TranslationString::query()->where('group', 'hacker')->count())->toBe(0);
});

it('سلول خالی ترجمه را پاک می‌کند (برگشت به متن زبان پیش‌فرض)', function () {
    csvModuleOn();
    csvEnglish();
    Setting::set('site_title', 'آرتا رسانه');
    Strings::put('en', TranslationString::GROUP_SETTING, 'site_title', 'Arta Rasaneh');

    $this->actingAs(csvAdmin())->post(route('admin.languages.strings.import'), [
        'locale' => 'en',
        'file'   => csvFile([['setting', 'site_title', 'آرتا رسانه', '']]),
    ])->assertRedirect();

    Strings::flush();
    expect(Strings::map('en', TranslationString::GROUP_SETTING))->not->toHaveKey('site_title');
});

it('جداکننده‌ی نقطه‌ویرگول (Excel) هم خوانده می‌شود', function () {
    csvModuleOn();
    csvEnglish();
    Setting::set('site_title', 'آرتا رسانه');

    $this->actingAs(csvAdmin())->post(route('admin.languages.strings.import'), [
        'locale' => 'en',
        'file'   => csvFile([['setting', 'site_title', '', 'Arta Rasaneh']], ';'),
    ])->assertRedirect();

    Strings::flush();
    expect(Strings::map('en', TranslationString::GROUP_SETTING)['site_title'] ?? null)->toBe('Arta Rasaneh');
});

it('رشته‌های رابط پنل و متن ثابت قالب هم در CSV می‌آیند و برمی‌گردند', function () {
    csvModuleOn();
    csvEnglish();
    Strings::put('en', TranslationString::GROUP_THEME, 'read_more', '');
    TranslationString::query()->create(['locale' => 'en', 'group' => TranslationString::GROUP_THEME, 'key' => 'read_more', 'value' => null]);
    Strings::flush();

    $csv = $this->actingAs(csvAdmin())
        ->get(route('admin.languages.strings.export', ['locale' => 'en']))->assertOk()->streamedContent();

    expect($csv)->toContain('theme,read_more')
        ->and($csv)->toContain(AdminUiTranslator::GROUP . ',');

    $uiKey = array_key_first(AdminUiTranslator::seed('en'));

    $this->actingAs(csvAdmin())->post(route('admin.languages.strings.import'), [
        'locale' => 'en',
        'file'   => csvFile([
            [TranslationString::GROUP_THEME, 'read_more', '', 'Read more'],
            [AdminUiTranslator::GROUP, $uiKey, '', 'Imported UI'],
        ]),
    ])->assertRedirect();

    Strings::flush();
    expect(Strings::map('en', TranslationString::GROUP_THEME)['read_more'] ?? null)->toBe('Read more')
        ->and(Strings::map('en', AdminUiTranslator::GROUP)[$uiKey] ?? null)->toBe('Imported UI');
});

it('ورود برای زبان پیش‌فرض ۴۲۲ می‌دهد', function () {
    csvModuleOn();
    csvEnglish();

    $this->actingAs(csvAdmin())->post(route('admin.languages.strings.import'), [
        'locale' => 'fa',
        'file'   => csvFile([['setting', 'site_title', '', 'x']]),
    ])->assertStatus(422);
});

it('صفحه‌ی رشته‌ها دکمه‌ی دریافت و فرم ورود را نشان می‌دهد', function () {
    csvModuleOn();
    csvEnglish();

    $this->actingAs(csvAdmin())->get(route('admin.languages.strings', ['locale' => 'en']))->assertOk()
        ->assertSee('دریافت CSV')
        ->assertSee(route('admin.languages.strings.import'), false);
});
