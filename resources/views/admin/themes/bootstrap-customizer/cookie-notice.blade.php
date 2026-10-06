{{-- ═══ سطح ۳ — عمومی ‹ پیغام کوکی ═══
     طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا شده
     (audit کامل + تست end-to-end واقعی + ۱ باگ واقعی رفع شد: پیش‌نمایش
     زنده بعد از ناوبری داخل آیفریم گم می‌شد — دقیقاً همون کلاس باگِ
     «طرح‌بندی»، RULES.md ۴.۱؛ جزئیات در applyCookieNoticeSettings() —
     رفع واقعی‌اش توی bootstrap-customizer.js بود، نه اینجا، چون این یک
     مشکل سیم‌کشی JS بود نه منطق PHP). طبق عکس کاربر: فقط یک دراپ‌داون
     (غیرفعال + ۵ موقعیت)، پیش‌فرض غیرفعال. علامت سوال طبق قانون سراسری
     این پنل حذف شد. این بخش هیچ کاشی GSE/`.pbc-grid` ندارد، پس نیازی به
     JS جدا (۴.۹) نبود. --}}
<div class="pbc-page" data-page="general-cookie-notice">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>پیغام کوکی</span></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>پیغام کوکی</span>
            <select class="pbc-select" id="pbcCookieNoticePosition">
                @foreach([
                    'disabled' => '~ غیرفعال ~', 'bottom-left' => 'پایین چپ', 'bottom-center' => 'پایین وسط',
                    'bottom-right' => 'پایین راست', 'top-left' => 'بالا چپ', 'top-right' => 'بالا راست',
                ] as $cnVal => $cnLabel)
                    <option value="{{ $cnVal }}" @selected($settings['cookie_notice_position'] === $cnVal)>{{ $cnLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <p class="pbc-placeholder-note" id="pbcCookieNoticeNote" style="{{ $settings['cookie_notice_position'] === 'disabled' ? 'display:none' : '' }}">
        تنظیمات اختصاصی متن/دکمه‌ی پیغام کوکی طبق اسکرین‌شات بعدی شما ساخته می‌شه.
    </p>
</div>
