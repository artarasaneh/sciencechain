{{--
    ویجت «بردکرامب» (breadcrumb) — رندرر PHP (قانون ۴.۷). هم‌ارز JS: js/widgets/breadcrumb.js

    چرا ساخته شد (۲۰۲۶-۱۱-۲۵، گزارش سئو بند ۵ — CLS): در «قالب تک‌نوشته» بردکرامب با یک اسکریپت
    درون‌خطی از JSON-LD ساخته می‌شد؛ روی گوشی کند این کار بعد از نمایش اول اتفاق می‌افتاد و ارتفاع
    nav از ۲۴ به ۷۲ پیکسل می‌رفت (کل متن حدود ۲۰۰ پیکسل پایین می‌پرید، CLS میدانی ۰٫۶).
    حالا همان مسیر سمت سرور در HTML است و هیچ جابه‌جایی نمی‌ماند.

    خروجی عیناً همان ساختار قبلی است (nav.ar-crumbs > ol > li) تا CSS موجود دست نخورد.
    منبع مسیر: App\Support\SeoSchema::crumbs() — همان آرایه‌ای که BreadcrumbList از آن ساخته می‌شود.
    ۲۰۲۶-۱۲-۰۸: «ظاهر پیش‌فرض» (content.styled) ⇒ کلاس ar-crumbs--styled با CSS پایه در runtime.css (افقی، جداکننده‌ی «/»).
    تا امروز این ویجت هیچ CSS پایه‌ای نداشت و ظاهرش فقط از CSS سفارشی برگه می‌آمد (بدون آن فهرست عمودی شماره‌دار)؛
    ویجت‌های ذخیره‌شده‌ی قبلی این کلید را ندارند ⇒ ظاهر سایت‌های فعلی دست نمی‌خورد. ویجت تازه روشن است.
--}}
@php
    $c = $content ?? [];
    $pbBcSkip   = trim((string) ($c['skipUrls'] ?? '/blog'));           // آدرس‌هایی که در مسیرِ نمایشی نیایند
    $pbBcCur    = ($c['showCurrent'] ?? true) ? true : false;           // آخرین آیتم (عنوان صفحه‌ی جاری)
    $pbBcCrumbs = \App\Support\SeoSchema::crumbs();
    if ($pbBcCrumbs === []) {
        // برگه‌ی قالب که مستقیم دیده می‌شود (یا حلقه‌ای بدون رکورد): فقط خانه + عنوان رکورد اگر بود
        $pbBcModel  = $loopRecord['model'] ?? null;
        $pbBcTitle  = $pbBcModel->title ?? $pbBcModel->name ?? null;
        $pbBcCrumbs = array_values(array_filter([['خانه', url('/')], $pbBcTitle ? [(string) $pbBcTitle, null] : null]));
    }
    $pbBcSkipList = array_filter(array_map('trim', explode(',', $pbBcSkip)));
    // «شروع» مسیر همیشه می‌ماند؛ فقط آیتم‌های میانی با آدرسِ فهرست‌شده حذف می‌شوند
    $pbBcItems = [];
    foreach (array_values($pbBcCrumbs) as $pbBcI => $pbBcC) {
        $pbBcUrl = $pbBcC[1] ?? null;
        if ($pbBcI > 0 && $pbBcUrl) {
            $pbBcPath = rtrim((string) parse_url($pbBcUrl, PHP_URL_PATH), '/');
            foreach ($pbBcSkipList as $pbBcS) {
                if ($pbBcPath === rtrim($pbBcS, '/')) {
                    continue 2; // ۱ = حلقه‌ی نادیده‌ها، ۲ = حلقه‌ی مسیر ⇒ سراغ آیتم بعدیِ مسیر
                }
            }
        }
        $pbBcItems[] = [(string) ($pbBcC[0] ?? ''), $pbBcUrl];
    }
    if (! $pbBcCur && count($pbBcItems) > 1) {
        array_pop($pbBcItems);
    }
@endphp
<nav class="ar-crumbs{{ !empty($c['styled']) ? ' ar-crumbs--styled' : '' }}" aria-label="مسیر راهنما"><ol>@foreach($pbBcItems as $pbBcI => $pbBcIt)@php($pbBcLast = $pbBcI === count($pbBcItems) - 1)<li{!! $pbBcLast && count($pbBcItems) > 1 ? ' aria-current="page"' : '' !!}>@if($pbBcIt[1] && ! $pbBcLast)<a href="{{ $pbBcIt[1] }}" title="{{ $pbBcIt[0] }}">{{ $pbBcIt[0] }}</a>@else{{ $pbBcIt[0] }}@endif</li>@endforeach</ol></nav>
