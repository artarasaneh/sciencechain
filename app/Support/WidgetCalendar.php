<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Carbon;

/**
 * ابزارک «تقویم» — دقیقاً مثل ویجت Calendar خودِ وردپرس (که هیچ تنظیمی جز
 * «عنوان» نداره ولی یک گرید ماهانه‌ی واقعی رندر می‌کنه): گرید هفته‌به‌هفته‌ی
 * یک ماه، روزهایی که حداقل یک نوشته‌ی منتشرشده دارن (بر اساس published_at،
 * دقیقاً همون ستونی که ابزارک «بایگانی‌ها» ازش استفاده می‌کنه) به صفحه‌ی
 * همون روز لینک می‌شن؛ «امروز» هایلایت می‌شه.
 *
 * تفسیر گزارش‌شده (نه حدس): تاریخ‌ها میلادی‌ان (دقیقاً مثل بایگانی‌ها)، فقط
 * با نام ماه/روزهای هفته‌ی فارسی (locale فارسیِ از قبل فعالِ این پروژه،
 * `config('app.locale')==='fa'`، همون چیزی که `translatedFormat` در ابزارک
 * «بایگانی‌ها» هم ازش استفاده می‌کنه)؛ شروع هفته از شنبه — رفتار پیش‌فرض
 * واقعیِ `Carbon::startOfWeek()` روی locale فارسی (تأیید شده با تست مستقیم،
 * نه فرض)، نه یک انتخاب دستی.
 */
class WidgetCalendar
{
    /** نام تک‌حرفیِ روزهای هفته — Carbon روی locale فارسی فقط نام کامل
     *  می‌ده (`translatedFormat('D')` هم «شنبه» تمام می‌ده، نه مخفف)،
     *  پس نگاشت صریح لازمه؛ کلید = Carbon::dayOfWeek (۰=یکشنبه..۶=شنبه). */
    private const WEEKDAY_SHORT = [
        0 => 'ی', 1 => 'د', 2 => 'س', 3 => 'چ', 4 => 'پ', 5 => 'ج', 6 => 'ش',
    ];

    /**
     * @return array{
     *   monthLabel: string,
     *   weekDayLabels: array<int, string>,
     *   weeks: array<int, array<int, array{day:int, date:string, isToday:bool, hasPosts:bool}|null>>,
     *   prevMonth: string,
     *   nextMonth: string,
     * }
     */
    public static function build(?string $monthParam = null): array
    {
        $month = ($monthParam && preg_match('/^\d{4}-\d{2}$/', $monthParam))
            ? Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth()
            : Carbon::now()->startOfMonth();

        $daysWithPosts = Post::where('status', 'published')
            ->whereBetween('published_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->pluck('published_at')
            ->filter()
            ->map(fn ($d) => $d->day)
            ->unique()
            ->all();

        $today = Carbon::today();
        $gridStart = $month->copy()->startOfWeek();
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek();

        $weeks = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                if ($cursor->month !== $month->month || $cursor->year !== $month->year) {
                    $week[] = null;
                } else {
                    $week[] = [
                        'day' => $cursor->day,
                        'date' => $cursor->format('Y-m-d'),
                        'isToday' => $cursor->isSameDay($today),
                        'hasPosts' => in_array($cursor->day, $daysWithPosts, true),
                    ];
                }
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        $weekDayLabels = [];
        $d = $gridStart->copy();
        for ($i = 0; $i < 7; $i++) {
            $weekDayLabels[] = self::WEEKDAY_SHORT[$d->dayOfWeek];
            $d->addDay();
        }

        return [
            'monthLabel' => $month->translatedFormat('F Y'),
            'weekDayLabels' => $weekDayLabels,
            'weeks' => $weeks,
            'prevMonth' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
        ];
    }
}
