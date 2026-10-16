@php
    // برای type=calendar، `content` فقط شامل عنوان است — دقیقاً مثل ویجت
    // Calendar خودِ وردپرس (هیچ تنظیمی جز عنوان نداره). گرید واقعی ماهانه
    // در App\Support\WidgetCalendar ساخته می‌شه (توضیح کامل تفسیرهای
    // میلادی/locale فارسی/شروع هفته از شنبه در همون فایل).
    //
    // ماهِ در حال نمایش از پارامتر ?cal_month=YYYY-MM روی همین URL خونده
    // می‌شه (نه یک تنظیم ویجت) — چون این ویجت می‌تونه روی هر صفحه‌ای
    // (نه فقط /blog) ظاهر بشه، دکمه‌های قبلی/بعدی فقط همین پارامتر رو
    // روی URL فعلی عوض می‌کنن تا بقیه‌ی صفحه دست‌نخورده بمونه.
    $calData = \App\Support\WidgetCalendar::build(request()->get('cal_month'));

    $pbcClasses = ['site-footer__widget', 'footer-calendar'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="calendar">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <table class="pbc-widget-calendar" data-widget-content>
        <caption class="pbc-widget-calendar__caption">
            <a href="{{ request()->fullUrlWithQuery(['cal_month' => $calData['prevMonth']]) }}" class="pbc-widget-calendar__nav" aria-label="ماه قبل">&#8594;</a>
            <span>{{ $calData['monthLabel'] }}</span>
            <a href="{{ request()->fullUrlWithQuery(['cal_month' => $calData['nextMonth']]) }}" class="pbc-widget-calendar__nav" aria-label="ماه بعد">&#8592;</a>
        </caption>
        <thead>
            <tr>
                @foreach($calData['weekDayLabels'] as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($calData['weeks'] as $week)
                <tr>
                    @foreach($week as $cell)
                        @if($cell === null)
                            <td>&nbsp;</td>
                        @elseif($cell['hasPosts'])
                            <td class="pbc-widget-calendar__has-posts @if($cell['isToday']) pbc-widget-calendar__today @endif">
                                <a href="{{ route('blog.index', ['day' => $cell['date']]) }}">{{ $cell['day'] }}</a>
                            </td>
                        @else
                            <td @if($cell['isToday']) class="pbc-widget-calendar__today" @endif>{{ $cell['day'] }}</td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<style>
    .pbc-widget-calendar { width: 100%; border-collapse: collapse; text-align: center; font-size: 13px; }
    .pbc-widget-calendar th, .pbc-widget-calendar td { padding: 6px 2px; }
    .pbc-widget-calendar__caption { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; font-weight: 600; }
    .pbc-widget-calendar__nav { text-decoration: none; padding: 0 6px; }
    .pbc-widget-calendar__has-posts a { display: block; font-weight: 700; text-decoration: underline; }
    .pbc-widget-calendar__today { border-radius: 4px; background: rgba(25, 103, 210, 0.15); }
</style>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
