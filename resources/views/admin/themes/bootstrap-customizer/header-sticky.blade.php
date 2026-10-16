{{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (چسبان) (Capture245) ═══
     یک صفحه‌ی کاملاً مستقل و جدا از سه Setting قدیمی‌تر «سربرگ چسبان»ی داخل «الگوی دلخواه»
     (`header_sticky_*`) — عمداً کلید متفاوت (`sticky_page_*`) تا تداخل نکنن.

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-sticky.js
                            HEADER_STICKY_GSE_TARGETS (۵ کاشی «طرح»؛ spread در همون جای قبلی literal اصلی GSE_TARGETS)،
                            headerStickyDraft() (spread در همون جای قبلی draft)، initHeaderStickyLivePreview()
                            (listenerهای پیش‌نمایش زنده — همون نقطه‌ی قبلی، کنار «پاورقی ‹ تنظیمات بیشتر»)،
                            initHeaderStickySection() (listenerهای draft پنل — همون نقطه‌ی قبلی).
                            resendHeaderStickyPreview() (پیام 'sticky_header' — در بلوک iframe load هم صدا زده می‌شه).
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerStickyDefaults() / headerStickyRules() /
                            applyHeaderStickySettings() (grep: headerSticky / HeaderSticky)؛ ثابت‌های
                            STICKY_PAGE_TYPE_OPTIONS / STICKY_PAGE_MOBILE_TYPE_OPTIONS بالای همون کنترلر.
     ④ رندر سایت:          app/Support/HeaderSticky.php (کلاس‌های body: bsc-st-main / bsc-st-top / bsc-st-bot / bsc-st-smart)؛
                            CSS → resources/themes/bootstrap-classic/views/frontend/partials/_header_sticky_styles.blade.php؛
                            اسکریپت سایت (چیدن چسبان‌ها روی هم + «چسبان هوشمند») → _header_sticky_scroll.blade.php
     ⑤ پیش‌نمایش سایت:     resources/themes/bootstrap-classic/views/frontend/partials/_header_sticky_preview.blade.php
                            (bscHeaderStickyPagePreview، داخل <script> اصلی لایوت؛ شاخه‌ی listener 'sticky_header' فقط
                            یک خط صدا زدن).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - رشته‌ی کلاس <body> لایوت (سه فراخوانی HeaderSticky در همون سه جای قبلی)؛
     - GSE_STYLE_KEYS کنترلر (sticky_container_style … sticky_menus_style)؛ GSE مشترک (gse-popup / gseSet)؛
       $bsGseSelectors / BSC_GSE_SELECTORS لایوت (HeaderSticky::gseSelectors() در همون array_merge / Object.assign)؛
     - کلاس‌های .bsc-main-header / .bsc-topbar (هدر قالب و موتور مشترک نوارها) که CSS این بخش روشون می‌شینه.
     - --bsc-admin-bar (ارتفاع نوار ادمین سراسری، فقط مدیر واردشده؛ آیفریم پیش‌نمایش ۰) در
       resources/views/frontend/partials/_admin_toolbar.blade.php — همه‌ی top/transformهای چسبان این بخش و سربرگ چسبان
       دلخواه باهاش جابه‌جا می‌شن (🐛 audit ۲۰۲۶-۱۰-۱۶: قبلاً ۳۲px بالای هر عنصر چسبان زیر اون نوار می‌رفت)؛
     - «ساخت سربرگ چسبان دلخواه» ↔ بخش «سربرگ (الگوی دلخواه)»: App\Support\HeaderCustomSticky (enabled/smart)،
       _header_custom_sticky(_preview).blade.php، #pbcHeaderStickyFields در header-pattern.blade.php/.js.

     یافته‌های باز audit ۲۰۲۶-۱۰-۰۷ (گزارش شد، رفع نشده — جزئیات در CHANGELOG-ARCHIVE.md):
     ۱. ✅ رفع شد: resendHeaderStickyPreview() در بلوک iframe load (پیش‌نمایش با ناوبری حفظ می‌شه).
     ۲. ✅ رفع شد: CSS چسبان فقط روی نوار بالای واقعی (.bsc-topbar:not(.bsc-bar)) می‌شینه.
     ۳. ✅ ساخته شد: bsc-st-bot (نوار پائین) + چیدن عناصر چسبان روی هم (--bsc-st-off-*، _header_sticky_scroll).
     ۴. ✅ ساخته شد: «ساخت سربرگ چسبان دلخواه» موتور سربرگ چسبان دلخواهِ «الگوی دلخواه» رو با برگه‌ی همون‌جا روشن می‌کنه
        (HeaderSticky::custom() → HeaderCustomSticky؛ راهنما + لینک زیر دراپ‌داون؛ پیش‌نمایش BSC_CS_PAGE/bscCsPage).
     ۵. ✅ رفع شد: گزینه‌ی جدید «سربرگ اصلی چسبان» (main-sticky) = پیش‌فرض ذخیره‌نشده، همون رفتار سایت.
     ۶. ✅ «موبایل چسبان» ساخته شد: override زیر ۹۹۲px (bsc-stm-on / bsc-stm-smart، HeaderSticky::mobileClass()).
        ✅ ۵ کاشی «طرح» ساخته شدن: فقط در حالت «چسبیده» (bsc-st-stuck / -d / -m) — HeaderSticky::gseSelectors().

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-sticky">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - چسبان</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نوع</span>
                        <select class="pbc-select" id="pbcStickyPageType">
                            <option value="disabled" {{ $settings['sticky_page_type'] === 'disabled' ? 'selected' : '' }}>غیرفعال</option>
                            <option value="main-sticky" {{ $settings['sticky_page_type'] === 'main-sticky' ? 'selected' : '' }}>سربرگ اصلی چسبان</option>
                            <option value="topbar-sticky" {{ $settings['sticky_page_type'] === 'topbar-sticky' ? 'selected' : '' }}>نوار بالا چسبان</option>
                            <option value="bottombar-sticky" {{ $settings['sticky_page_type'] === 'bottombar-sticky' ? 'selected' : '' }}>نوار پائین چسبان</option>
                            <option value="all-headers" {{ $settings['sticky_page_type'] === 'all-headers' ? 'selected' : '' }}>همه سربرگ‌ها</option>
                            <option value="topbar-plus-main" {{ $settings['sticky_page_type'] === 'topbar-plus-main' ? 'selected' : '' }}>نوار بالا سربرگ + سربرگ</option>
                            <option value="bottombar-plus-main" {{ $settings['sticky_page_type'] === 'bottombar-plus-main' ? 'selected' : '' }}>نوار پائین سربرگ + سربرگ</option>
                            <option value="topbar-plus-bottombar" {{ $settings['sticky_page_type'] === 'topbar-plus-bottombar' ? 'selected' : '' }}>نوار بالا سربرگ + نوار پائین سربرگ</option>
                            <option value="custom" {{ $settings['sticky_page_type'] === 'custom' ? 'selected' : '' }}>ساخت سربرگ چسبان دلخواه</option>
                        </select>
                    </div>
                    <p class="pbc-field-hint" id="pbcStickyPageCustomHint" style="margin:4px 0 0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis{{ $settings['sticky_page_type'] === 'custom' ? '' : ';display:none' }}" title="برگه‌ی سربرگ چسبان دلخواه در «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ «چسبان دلخواه» انتخاب می‌شه">برگه از <span data-goto="header-pattern" style="color:#1967d2;cursor:pointer;text-decoration:underline">سربرگ (الگوی دلخواه) ‹ چسبان دلخواه</span></p>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>چسبان هوشمند</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['sticky_page_smart_enabled'] ? 'is-active' : '' }}" id="pbcStickyPageSmartEnabled">{{ $settings['sticky_page_smart_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>موبایل چسبان</span>
                        <select class="pbc-select" id="pbcStickyPageMobileType">
                            <option value="" {{ $settings['sticky_page_mobile_type'] === '' ? 'selected' : '' }}>~ انتخاب ~</option>
                            <option value="sticky" {{ $settings['sticky_page_mobile_type'] === 'sticky' ? 'selected' : '' }}>چسبان</option>
                            <option value="smart-sticky" {{ $settings['sticky_page_mobile_type'] === 'smart-sticky' ? 'selected' : '' }}>چسبان هوشمند</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="sticky-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="sticky-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="sticky-mobile-inner-row"><i class="fa-solid fa-mobile-screen"></i><span>ردیف داخلی موبایل</span></div>
                    <div class="pbc-tile" data-gse-open="sticky-mobile-container"><i class="fa-solid fa-mobile"></i><span>کانتینر موبایل</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="sticky-menus"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                </div>
            </div>
