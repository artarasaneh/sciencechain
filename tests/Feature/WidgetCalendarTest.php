<?php

use App\Models\Post;
use App\Models\User;
use App\Support\WidgetCalendar;
use Illuminate\Support\Carbon;

/**
 * ابزارک «تقویم» (App\Support\WidgetCalendar) — گرید ماهانه‌ی واقعی،
 * روزهای دارای نوشته‌ی منتشرشده، هایلایت «امروز».
 */

function wcPublishedPost(string $publishedAt): Post
{
    $user = User::first() ?? User::factory()->create();

    return Post::create([
        'user_id' => $user->id,
        'title' => 'نوشته تست',
        'slug' => 'wc-post-' . uniqid(),
        'content' => '<p>متن</p>',
        'status' => 'published',
        'published_at' => $publishedAt,
    ]);
}

test('a month with no posts has an empty grid with no linked days', function () {
    $data = WidgetCalendar::build('2026-10');

    $allCells = collect($data['weeks'])->flatten(1)->filter();
    expect($allCells->every(fn ($c) => $c['hasPosts'] === false))->toBeTrue();
});

test('days with a published post are flagged hasPosts, days without are not', function () {
    wcPublishedPost('2026-10-05 10:00:00');
    wcPublishedPost('2026-10-15 10:00:00');

    $data = WidgetCalendar::build('2026-10');
    $cells = collect($data['weeks'])->flatten(1)->filter()->keyBy('day');

    expect($cells[5]['hasPosts'])->toBeTrue()
        ->and($cells[15]['hasPosts'])->toBeTrue()
        ->and($cells[6]['hasPosts'])->toBeFalse();
});

test('a post outside the requested month is not counted', function () {
    wcPublishedPost('2026-09-20 10:00:00');
    wcPublishedPost('2026-11-02 10:00:00');

    $data = WidgetCalendar::build('2026-10');
    $allCells = collect($data['weeks'])->flatten(1)->filter();

    expect($allCells->every(fn ($c) => $c['hasPosts'] === false))->toBeTrue();
});

test('a draft post is never counted, only published ones', function () {
    $user = User::factory()->create();
    Post::create([
        'user_id' => $user->id,
        'title' => 'پیش‌نویس',
        'slug' => 'wc-draft-' . uniqid(),
        'content' => '<p>متن</p>',
        'status' => 'draft',
        'published_at' => '2026-10-15 10:00:00',
    ]);

    $data = WidgetCalendar::build('2026-10');
    $cells = collect($data['weeks'])->flatten(1)->filter()->keyBy('day');

    expect($cells[15]['hasPosts'])->toBeFalse();
});

test('today is flagged isToday only for the real current day', function () {
    Carbon::setTestNow(Carbon::create(2026, 10, 11, 12, 0, 0));

    $data = WidgetCalendar::build('2026-10');
    $cells = collect($data['weeks'])->flatten(1)->filter()->keyBy('day');

    expect($cells[11]['isToday'])->toBeTrue()
        ->and($cells[10]['isToday'])->toBeFalse()
        ->and($cells[12]['isToday'])->toBeFalse();

    Carbon::setTestNow();
});

test('an invalid or missing month param falls back to the current month', function () {
    Carbon::setTestNow(Carbon::create(2026, 10, 11, 12, 0, 0));

    $withoutParam = WidgetCalendar::build(null);
    $withInvalidParam = WidgetCalendar::build('not-a-month');

    expect($withoutParam['monthLabel'])->toBe($withInvalidParam['monthLabel'])
        ->and($withoutParam['prevMonth'])->toBe('2026-09')
        ->and($withoutParam['nextMonth'])->toBe('2026-11');

    Carbon::setTestNow();
});

test('the grid starts on Saturday and ends on Friday for every week', function () {
    $data = WidgetCalendar::build('2026-10');

    expect($data['weekDayLabels'])->toBe(['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج']);
    foreach ($data['weeks'] as $week) {
        expect($week)->toHaveCount(7);
    }
});

test('december to january month navigation does not overflow the year', function () {
    $data = WidgetCalendar::build('2026-12');

    expect($data['nextMonth'])->toBe('2027-01');

    $janData = WidgetCalendar::build('2027-01');
    expect($janData['prevMonth'])->toBe('2026-12');
});
