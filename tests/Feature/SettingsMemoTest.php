<?php

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Setting::get() — حافظه‌ی درخواست‌محور (App\Support\SettingsMemo): همه‌ی
 * تنظیمات با یک کوئری، خوندن بعد از نوشتن تازه، خالی شدن بین درخواست/job.
 */

function smCount(callable $fn): int
{
    DB::flushQueryLog(); DB::enableQueryLog();
    $fn();
    $n = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], '"settings"'))->count();
    DB::disableQueryLog();

    return $n;
}

test('many reads cost a single query', function () {
    Setting::set('sm_a', 'A'); Setting::set('sm_b', 'B');
    app()->forgetScopedInstances();

    $n = smCount(function () {
        foreach (range(1, 50) as $i) { Setting::get('sm_a'); Setting::get('sm_b'); Setting::get('sm_missing', 'd'); }
    });
    expect($n)->toBe(1);
});

test('read after write in the same request sees the new value, including delete', function () {
    expect(Setting::get('sm_x', 'def'))->toBe('def');
    Setting::set('sm_x', 'one');
    expect(Setting::get('sm_x'))->toBe('one');
    Setting::set('sm_x', 'two');
    expect(Setting::get('sm_x'))->toBe('two');
    Setting::where('key', 'sm_x')->first()->delete();
    expect(Setting::get('sm_x', 'gone'))->toBe('gone');
});

test('typed values are cast exactly as before', function () {
    Setting::create(['key' => 'sm_bool', 'value' => '1', 'type' => 'boolean']);
    Setting::create(['key' => 'sm_int', 'value' => '42', 'type' => 'integer']);
    Setting::create(['key' => 'sm_json', 'value' => '{"a":[1,2]}', 'type' => 'json']);

    expect(Setting::get('sm_bool'))->toBeTrue()
        ->and(Setting::get('sm_int'))->toBe(42)
        ->and(Setting::get('sm_json'))->toBe(['a' => [1, 2]]);
});

test('the memo is scoped: a new request or queue job never sees stale values', function () {
    Setting::set('sm_s', 'old');
    expect(Setting::get('sm_s'))->toBe('old');
    // نوشتن خارج از مدل (مثلاً پروسه‌ی دیگه) ⇒ در همین درخواست memo دست‌نخورده
    DB::table('settings')->where('key', 'sm_s')->update(['value' => 'new']);
    expect(Setting::get('sm_s'))->toBe('old');
    // لاراول بین درخواست‌های Octane و jobهای صف scoped instanceها رو خالی می‌کنه
    app()->forgetScopedInstances();
    expect(Setting::get('sm_s'))->toBe('new');
});

test('a failed first load (table not there yet) does not leave the memo permanently empty', function () {
    Setting::set('memo_poison_check', 'ok');
    $memo = app(\App\Support\SettingsMemo::class);
    $memo->flush();

    \Illuminate\Support\Facades\Schema::rename('settings', 'settings_tmp_away');
    try {
        $memo->row('memo_poison_check');
    } catch (\Throwable $e) {
        // همان چیزی که صداکننده‌های با try/catch می‌بینند
    }
    \Illuminate\Support\Facades\Schema::rename('settings_tmp_away', 'settings');

    expect(Setting::get('memo_poison_check'))->toBe('ok');
});
