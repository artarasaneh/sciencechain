{{-- ═══ سطح ۳ — عمومی ‹ پیغام کوکی ═══ رضایت کوکی طبق GDPR/ePrivacy (تصمیم‌های کاربر ۲۰۲۶-۱۰-۱۵؛ جزئیات
     بالای App\Support\CookieConsent). یادداشت توسعه‌دهنده‌ی قبلی («طبق اسکرین‌شات بعدی شما ساخته می‌شه») حذف شد.

     نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰):
     - پنل: همین فایل
     - JS پنل: resources/js/bootstrap-customizer/sections/cookie-notice.js (draft + listenerها + resend آیفریم)
     - ذخیره: cookieNoticeDefaults()/cookieNoticeRules()/applyCookieNoticeSettings() در BootstrapCustomizerController
     - منطق/پیکربندی: app/Support/CookieConsent.php
     - رندر + موتور رضایت روی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_cookie_consent.blade.php
       (include در layouts/app.blade.php؛ پیش‌نمایش زنده = شاخه‌ی یک‌خطی `cookie_notice` در listener همان layout)
     - Google Analytics (ID از /admin/settings ‹ سئو) زیر دسته‌ی «تحلیلی»: همان partial
     - ثبت ناشناس رضایت: Front\CookieConsentController (POST /cookie-consent) + App\Models\CookieConsentLog +
       migration 2026_10_15_000002_create_cookie_consents_table
     - گزارش ادمین: Admin\CookieConsentController + resources/views/admin/cookie-consents/index.blade.php
     - تست: tests/Feature/CookieConsentTest.php --}}
@php
    $ccPositions = [
        'disabled' => '~ غیرفعال ~', 'bottom-bar' => 'نوار تمام‌عرض پایین', 'bottom-left' => 'پایین چپ',
        'bottom-center' => 'پایین وسط', 'bottom-right' => 'پایین راست', 'top-left' => 'بالا چپ', 'top-right' => 'بالا راست',
    ];
    $ccInput = fn (string $key, string $label) => '<div class="pbc-field"><div class="pbc-field-label"><span>' . e($label) . '</span>'
        . '<input type="text" class="pbc-color-hex" data-cookie-text="' . $key . '" style="flex:1;max-width:160px" value="' . e($settings['cookie_' . $key]) . '"></div></div>';
    $ccArea = fn (string $key, string $label) => '<div class="pbc-field"><label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">' . e($label) . '</label>'
        . '<textarea class="pbc-color-hex" data-cookie-text="' . $key . '" rows="3" style="width:100%;resize:vertical;text-align:right;min-height:70px">' . e($settings['cookie_' . $key]) . '</textarea></div>';
@endphp
<div class="pbc-page" data-page="general-cookie-notice">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>پیغام کوکی</span></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>پیغام کوکی</span>
            <select class="pbc-select" id="pbcCookieNoticePosition">
                @foreach($ccPositions as $cnVal => $cnLabel)
                    <option value="{{ $cnVal }}" @selected($settings['cookie_notice_position'] === $cnVal)>{{ $cnLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div id="pbcCookieFields" style="{{ $settings['cookie_notice_position'] === 'disabled' ? 'display:none' : '' }}">
        <p class="pbc-info-note">
            کوکی‌های غیرضروری فقط بعد از رضایت بازدیدکننده فعال می‌شوند. Google Analytics (از «تنظیمات ‹ سئو») خودکار در دسته‌ی «تحلیلی» است.
            برای اسکریپت‌های «کدهای دلخواه»، <code>type="text/plain"</code> و <code>data-cookie-category</code> با یکی از مقدارهای
            <code>analytics</code>، <code>marketing</code> یا <code>functional</code> بگذارید (فایل بیرونی یا iframe: آدرس در <code>data-src</code>).
        </p>

        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>مدت اعتبار رضایت (روز)</span>
                <input type="number" class="pb-input" id="pbcCookieDays" min="1" max="{{ \App\Support\CookieConsent::MAX_DAYS }}" style="width:70px;flex:none" value="{{ $settings['cookie_days'] }}">
            </div>
        </div>

        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>آیکون شناور تنظیمات</span>
                <label class="pbc-switch">
                    <input type="checkbox" id="pbcCookieFab" {{ $settings['cookie_fab'] ? 'checked' : '' }}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
            <div class="pbc-field-hint">هر لینکی با آدرس <code>#cookie-settings</code> (مثلاً در منوی پاورقی) هم پنجره‌ی تنظیمات را باز می‌کند.</div>
        </div>

        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>برگه‌ی سیاست کوکی</span>
                <select class="pbc-select" id="pbcCookiePolicyPage">
                    <option value="" @selected($settings['cookie_policy_page'] === '')>~ بدون لینک ~</option>
                    @foreach($settings['home_pages'] as $ccP)
                        <option value="page:{{ $ccP->id }}" @selected($settings['cookie_policy_page'] === 'page:' . $ccP->id)>{{ $ccP->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="pbc-section-bar"><span>متن بنر</span> <i class="fa-solid fa-cookie-bite"></i></div>
        {!! $ccInput('title', 'عنوان') !!}
        {!! $ccArea('text', 'متن پیغام') !!}
        {!! $ccInput('accept_text', 'دکمه‌ی پذیرش همه') !!}
        {!! $ccInput('reject_text', 'دکمه‌ی رد همه') !!}
        {!! $ccInput('settings_text', 'دکمه‌ی تنظیمات') !!}
        {!! $ccInput('policy_text', 'لینک سیاست کوکی') !!}

        <div class="pbc-section-bar"><span>پنجره‌ی تنظیمات</span> <i class="fa-solid fa-sliders"></i></div>
        {!! $ccInput('modal_title', 'عنوان پنجره') !!}
        {!! $ccInput('save_text', 'دکمه‌ی ذخیره') !!}
        @foreach(['necessary' => 'ضروری', 'analytics' => 'تحلیلی', 'marketing' => 'بازاریابی', 'functional' => 'عملکردی'] as $ccCat => $ccCatLabel)
            {!! $ccInput($ccCat . '_title', 'عنوان دسته‌ی ' . $ccCatLabel) !!}
            {!! $ccArea($ccCat . '_desc', 'توضیح دسته‌ی ' . $ccCatLabel) !!}
        @endforeach

        <div class="pbc-section-bar"><span>نسخه‌ی رضایت</span> <i class="fa-solid fa-rotate"></i></div>
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>نسخه‌ی فعلی: <b id="pbcCookieVersionLabel">{{ $settings['cookie_version'] }}</b></span>
                <button type="button" class="pbc-btn-small" id="pbcCookieRenew" title="بعد از «انتشار»، بنر دوباره به همه‌ی بازدیدکننده‌ها نشان داده می‌شود">رضایت دوباره از همه</button>
            </div>
            <div class="pbc-field-hint">وقتی کوکی یا سرویس تازه‌ای اضافه کردید، رضایت قبلی دیگر کافی نیست؛ این دکمه و سپس «انتشار».</div>
        </div>
    </div>
</div>
