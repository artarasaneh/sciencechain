{{--
    ویجت «مشخصات نوشته» (post-meta) — رندرر PHP (قانون ۴.۷). هم‌ارز JS: js/widgets/post-meta.js

    چرا ساخته شد (۲۰۲۶-۱۱-۲۵، گزارش سئو بند ۵ — CLS): این فهرست (نویسنده، دسته، تاریخ‌ها، زمان
    خواندن) در «قالب تک‌نوشته» با اسکریپت درون‌خطی از JSON-LD پر می‌شد. روی گوشی کند، ul از ارتفاع
    صفر به ۱۸۶ پیکسل می‌رسید ⇒ همه‌ی متن پایین می‌پرید (CLS میدانی ۰٫۶ در برابر ۰٫۰۲۵ آزمایشگاهی).
    حالا سمت سرور در HTML است: هیچ فضایی لازم نیست رزرو شود و هیچ‌چیز جابه‌جا نمی‌شود.

    خروجی عیناً همان ساختار قبلی است (ul.ar-meta-list > li.ar-m-author|ar-m-cat|ar-m-date|ar-m-read)
    تا CSS موجودِ قالب دست نخورد. تاریخ شمسی با App\Support\JalaliDate::formatLong (هم‌ارز Intl fa-IR).
--}}
@php
    $c = $content ?? [];
    $pbPmPost = (($loopRecord['source'] ?? '') === 'posts') ? ($loopRecord['model'] ?? null) : null;
    $pbPmItems = [];
    if ($pbPmPost) {
        $pbPmAuthor = $pbPmPost->user?->display_name ?: $pbPmPost->user?->name;
        if (($c['showAuthor'] ?? true) && $pbPmAuthor) {
            $pbPmItems[] = ['ar-m-author', 'توسط <strong>' . e($pbPmAuthor) . '</strong>'];
        }
        if (($c['showCategory'] ?? true) && $pbPmPost->category) {
            $pbPmItems[] = ['ar-m-cat', '<a href="' . e(route('category.show', $pbPmPost->category->slug)) . '">' . e($pbPmPost->category->name) . '</a>'];
        }
        $pbPmPub = $pbPmPost->published_at;
        $pbPmUpd = $pbPmPost->updated_at;
        $pbPmPubT = $pbPmPub ? \App\Support\JalaliDate::formatLong($pbPmPub) : '';
        $pbPmUpdT = $pbPmUpd ? \App\Support\JalaliDate::formatLong($pbPmUpd) : '';
        if (($c['showPublished'] ?? true) && $pbPmPubT !== '') {
            $pbPmItems[] = ['ar-m-date', 'منتشرشده ' . e($pbPmPubT)];
        }
        // «به‌روزرسانی» فقط وقتی تاریخش با انتشار یکی نیست (مثل نسخه‌ی قبلیِ جاوااسکریپتی)
        if (($c['showUpdated'] ?? true) && $pbPmUpdT !== '' && $pbPmUpdT !== $pbPmPubT) {
            $pbPmItems[] = ['ar-m-date', 'به‌روزرسانی ' . e($pbPmUpdT)];
        }
        if ($c['showReadingTime'] ?? true) {
            $pbPmMin = \App\Support\JalaliDate::readMinutes((string) $pbPmPost->content);
            $pbPmItems[] = ['ar-m-read', \App\Support\JalaliDate::faDigits((string) $pbPmMin) . ' دقیقه زمان خواندن'];
        }
    } else {
        // برگه‌ی قالب که مستقیم دیده می‌شود: نمونه، تا استایل دیده شود (هم‌ارز SAMPLE در نسخه‌ی JS)
        $pbPmItems = [
            ['ar-m-author', 'توسط <strong>نویسنده‌ی نمونه</strong>'],
            ['ar-m-cat', '<a href="#">دسته‌ی نمونه</a>'],
            ['ar-m-date', 'منتشرشده ' . \App\Support\JalaliDate::formatLong(now())],
            ['ar-m-read', '۵ دقیقه زمان خواندن'],
        ];
    }
@endphp
<ul class="ar-meta-list">@foreach($pbPmItems as $pbPmIt)<li class="{{ $pbPmIt[0] }}">{!! $pbPmIt[1] !!}</li>@endforeach</ul>
