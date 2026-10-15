{{-- ═══ عمومی ‹ سرعت و عملکرد ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/general-speed.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/general-speed.js
     ③ ذخیره (PHP):         BootstrapCustomizerController — speedPerformanceDefaults() / speedPerformanceRules() / applySpeedPerformanceSettings() + SPEED_DELAY_TOGGLES
     ④ منطق سایت:          هر جزء کلاس خودش را دارد (فهرست ✅ پایین همین کامنت) + app/Support/WidgetCache.php
     ⑥ پیش‌نمایش زنده:      ندارد (نتیجه‌ی بصری روشن/خاموش یکسان است)
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php (+ window.pbcInitial*
     همین بخش بالای همان فایل)؛ import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
{{-- ═══ سطح ۳ — عمومی ‹ سرعت و عملکرد ═══
     طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا شده
     (audit کامل + تست end-to-end واقعی هر ۱۴ فیلد — ۱۳ چک‌باکس «اجزای
     تأخیر رندر» از `SPEED_DELAY_TOGGLES` + سوییچ «Cache Widgets» — در هر
     دو جهت ۰→۱ و ۱→۰، بدون باگ کد). منطق PHP در
     speedPerformanceDefaults()/speedPerformanceRules()/
     applySpeedPerformanceSettings(). این بخش هیچ کاشی GSE/`.pbc-grid`
     ندارد، پس نیازی به JS جدا (۴.۹) نبود.
     ✅ «مگامنو» واقعیه (App\Support\MegaMenu — تأخیر ساخت پنل تا اولین تعامل).
     ✅ «متن راهنمای لوگو» واقعیه (App\Support\LogoSlogan — شعار لوگو، بدون CLS).
     ✅ «ابزارک‌های بوم خاموش» واقعیه (ناحیه‌ی ابزارک offcanvas — App\Support\OffcanvasWidgets).
     ✅ «فرم جستجوی سربرگ» واقعیه (فقط فرم‌های مخفی — App\Support\HeaderSearchForm).
     ✅ «پنل مخفی سربرگ» واقعیه (المان «محتوای کشویی» — App\Support\HeaderHiddenPanel).
     ✅ «ابزارک های پاورقی» واقعیه (ساخت نزدیک دید، بدون CLS — App\Support\FooterWidgets).
     ✅ «نوارهای بالا و پایین پاورقی» واقعیه (همون رفتار — App\Support\FooterBars).
     ✅ «جعبه تماس سریع» واقعیه (خودِ جعبه هم ساخته شد — App\Support\QuickContactBox).
     ✅ «ناوبری ثابت موبایل» واقعیه (موبایل فوراً، دسکتاپ هرگز — App\Support\MobileStickyNav).
     ✅ «بخش نظرات پست‌ها» واقعیه (نزدیک دید، بدون CLS — App\Support\PostComments).
     ✅ «بخش پست‌های مرتبط» واقعیه (نزدیک دید، بدون CLS — App\Support\RelatedPosts).
     ✅ «تب های مخفی محصولات» واقعیه (زبانه‌های غیرفعال تا تعامل/باز شدن — App\Support\ProductTabs).
     ✅ «عناصر سازنده صفحه بدون سئو» واقعیه (سوییچ دستی روی هر کانتینر آرت‌منتور — App\Support\BuilderLazyContainers).
     ✅ «Cache Widgets» واقعیه (کش HTML ابزارک‌ها، ابزارک‌های پویا مستثنا — App\Support\WidgetCache).
     ✅ هر ۱۴ فیلد این بخش اثر واقعی دارن.
     طبق تصریح کاربر: کادر طلایی مرجع در واقع ۳ پاراگراف
     هشدار داره (نه فقط متن کوتاهی که در عکس دیده می‌شه) —
     با همون سبک `.pbc-warning-note` که تا الان برای اخطارها
     استفاده کردیم (نه `.pbc-info-note` آبی). --}}
<div class="pbc-page" data-page="general-speed">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>سرعت و عملکرد</span></div>

    <p class="pbc-warning-note">
        با فعال کردن اجزای تأخیر رندر، سرعت وب‌سایت خود را بهبود بخشید. این بهینه‌سازی‌ها از بارگذاری عناصر سنگین DOM تا زمان تعامل کاربر جلوگیری می‌کنند تا حجم صفحه و اندازه DOM مرورگر کاهش یابد.
        <br><br>
        ⚠️ توجه: برخی از عناصر سازنده صفحه یا سایر افزونه‌هایی که به رندر استاندارد DOM متکی هستند، ممکن است با قالب‌های تأخیر رندر تداخل داشته باشند. پس از فعال‌سازی، صفحات خود را آزمایش کنید تا از سازگاری کامل آنها اطمینان حاصل شود.
        <br><br>
        ⚠️ هشدار: اگر هر عنصری حاوی محتوای مهم سئو (مانند عناوین، متن، فهرست‌ها یا تصاویر) است، آن فیلد گزینه را غیرفعال نگه دارید.
    </p>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">اجزای تأخیر رندر</label>
        <p class="pbc-field-hint" style="margin:0 0 8px">برای عملکرد بهینه، همه گزینه‌ها را فعال نگه دارید.</p>
        @foreach (\App\Http\Controllers\Admin\BootstrapCustomizerController::SPEED_DELAY_TOGGLES as $sdKey => $sdLabel)
            <label class="pbc-check-row"><span>{{ $sdLabel }}</span><input type="checkbox" class="pbc-checkbox" data-speed-delay-toggle="{{ $sdKey }}" {{ $settings['speed_delay_' . $sdKey] ? 'checked' : '' }}></label>
        @endforeach
    </div>

    <div class="pbc-section-bar"><span>تنظیمات بیشتر</span> <i class="fa-solid fa-gauge-high"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>Cache Widgets</span>
            <label class="pbc-switch">
                <input type="checkbox" id="pbcSpeedCacheWidgetsEnabled" {{ $settings['speed_cache_widgets_enabled'] ? 'checked' : '' }}>
                <span class="pbc-switch-track"></span>
            </label>
        </div>
    </div>
</div>
