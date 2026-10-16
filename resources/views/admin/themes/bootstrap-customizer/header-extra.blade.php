{{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (تنظیمات بیشتر) (Capture99) ═══
     «پیشخوان اضافی سربرگ»/«بنر بالا» عیناً `$renderPatternOptions` (تعریف‌شده در bootstrap-customizer.blade.php،
     مشترک با «الگوی دلخواه») رو reuse می‌کنن.

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-extra.js
                            registerHeaderExtraGseTargets() (۳ کاشی؛ همون نقطه‌ی قبلی بعد از «سربرگ (موبایل)»)،
                            headerExtraDraft() (spread همون جای قبلی draft)، initHeaderExtraSection() (listenerهای پنل —
                            همون نقطه‌ی قبلی)، initHeaderExtraLivePreview() (پیش‌نمایش زنده — همون نقطه‌ی قبلی).
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerExtraDefaults() / headerExtraRules() /
                            applyHeaderExtraSettings() (grep: headerExtra / HeaderExtra)؛ ثابت‌های گزینه‌های سه دراپ‌داون
                            افکت (MENU_*_EFFECT_OPTIONS) بالای همون کنترلر.
     ④ رندر سایت:          app/Support/HeaderExtra.php (کلاس‌های body افکت منو + داده‌ی بنر)؛
                            resources/themes/bootstrap-classic/views/frontend/partials/_header_extra_styles.blade.php (CSS بنر +
                            افکت‌های منو)، _header_extra_banner.blade.php (بنر بالای سایت + اسکریپت بستنش)،
                            _header_extra_scripts.blade.php (کلاس bs-mbo-on / bs-mbo-raise با باز/بسته‌شدن منوی کشویی)،
                            _header_extra_dashboard.blade.php («پیشخوان اضافی سربرگ» — پنل کشویی + زبانه، بعد از کل سربرگ)
     ⑤ پیش‌نمایش سایت:     resources/themes/bootstrap-classic/views/frontend/partials/_header_extra_preview.blade.php
                            (bscHeaderExtraMenuEffectsPreview / bscHeaderExtraBannerPreview / bscHeaderExtraDashboardPreview — داخل <script>
                            اصلی لایوت؛ شاخه‌های listener 'menu_effects' / 'header_banner' / 'header_dashboard' هر کدوم یک خط).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - $renderPatternOptions در bootstrap-customizer.blade.php؛ bs_pattern_html() در app/helpers.php؛
     - bootstrap-customizer.js: wirePillToggle() و openIconPicker() (کمکی‌های مشترک — به‌صورت پارامتر)؛
     - GSE_STYLE_KEYS کنترلر (header_extra_*_style)؛ bs_bar_gse_selectors() در app/helpers.php (سلکتورهای header_extra_*)؛
     - رشته‌ی کلاس <body> لایوت (HeaderExtra::bodyClasses() همون جای قبلی)؛ include بنر در components/theme/header.blade.php؛
       BSC_PAGE_URL پیش‌نمایش.

     یافته‌های audit ۲۰۲۶-۱۰-۰۷ (جزئیات در CHANGELOG-ARCHIVE.md):
     ۱. ✅ رفع شد: resendHeaderExtraPreview() در بلوک iframe load (افکت‌های منو + بنر).
     ۲. ✅ رفع شد: پیش‌نمایش بنر متنی مثل سایت escape + <br> (bscHeaderExtraBannerPreview).
     ۳. ✅ «پیشخوان اضافی سربرگ» ساخته شد: پنل کشویی با زبانه‌ی «پیشخوان» زیر سربرگ (_header_extra_dashboard، پیش‌نمایش
        'header_dashboard'). ✅ دکمه‌ی مداد «بنر بالا» واقعی شد: برگه‌ی انتخاب‌شده در آرت‌منتور (روی «پیش‌فرض» غیرفعال).
     ۴. ✅ رفع شد: دکمه‌ی ✕ حذف آیکون بنر (#pbcHeaderBannerIconClear).
     ۵. ✅ رفع شد: بالای پوشش فقط سربرگ/نوار بالا/نوار پائین سربرگ؛ نوارهای دیگه فقط با منوی کشویی باز خودشون (bs-mbo-raise).

     یافته‌های audit دوم ۲۰۲۶-۱۰-۱۶:
     ۶. ✅ رفع شد: کی‌فریم‌های افکت کشویی با translate/scale/rotate مستقل (نه transform) — منوی کشویی نوارها رو Popper با
        transform درون‌خطی جا می‌ده و افکت اون رو خنثی می‌کرد (منو ۳۸px بالا روی دکمه‌اش).
     ۷. ✅ رفع شد: «افکت منوهای داخلی» روی سطح سوم هاوری (.bsc-el-level3) — قبلاً هیچ گزینه‌ای اثر نداشت.
     ۸. ✅ رفع شد: پیش‌نمایش بنر با برگه‌ی بی‌محتوا/پیش‌نویس مثل سایت به «محتوا» برمی‌گرده (قبلاً پنهان می‌شد).

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-extra">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - تنظیمات بیشتر</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>کانتینر سربرگ</span>
                        <button type="button" class="pbc-social-icon-preview" data-gse-open="header-extra-container" title="کانتینر سربرگ"><i class="fa-regular fa-square"></i></button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>افکت‌های شناور منو</span> <i class="fa-solid fa-wand-magic-sparkles"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>پوشش پس‌زمینه برای منوی کشویی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['menu_hover_bg_overlay_enabled'] ? 'is-active' : '' }}" id="pbcMenuHoverBgOverlayEnabled">{{ $settings['menu_hover_bg_overlay_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>شفافیت منوها هنگام هاور</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['menu_hover_opacity_enabled'] ? 'is-active' : '' }}" id="pbcMenuHoverOpacityEnabled">{{ $settings['menu_hover_opacity_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افکت شناور</span>
                        <select class="pbc-select" id="pbcMenuHoverEffect">
                            <option value="default" {{ $settings['menu_hover_effect'] === 'default' ? 'selected' : '' }}>پیش‌فرض</option>
                            <option value="rotate-up-1" {{ $settings['menu_hover_effect'] === 'rotate-up-1' ? 'selected' : '' }}>چرخش به بالا نوع ۱</option>
                            <option value="rotate-up-2" {{ $settings['menu_hover_effect'] === 'rotate-up-2' ? 'selected' : '' }}>چرخش به بالا نوع ۲</option>
                            <option value="rotate-down" {{ $settings['menu_hover_effect'] === 'rotate-down' ? 'selected' : '' }}>چرخش به پائین</option>
                            <option value="rotate-right" {{ $settings['menu_hover_effect'] === 'rotate-right' ? 'selected' : '' }}>چرخش به راست</option>
                            <option value="rotate-left" {{ $settings['menu_hover_effect'] === 'rotate-left' ? 'selected' : '' }}>چرخش به چپ</option>
                            <option value="clock-rotate" {{ $settings['menu_hover_effect'] === 'clock-rotate' ? 'selected' : '' }}>چرخش عقربه‌ای</option>
                            <option value="zoom-in" {{ $settings['menu_hover_effect'] === 'zoom-in' ? 'selected' : '' }}>بزرگ‌نمایی</option>
                            <option value="zoom-out" {{ $settings['menu_hover_effect'] === 'zoom-out' ? 'selected' : '' }}>کوچک‌نمایی</option>
                            <option value="glitch" {{ $settings['menu_hover_effect'] === 'glitch' ? 'selected' : '' }}>اختلال فنی</option>
                            <option value="neon" {{ $settings['menu_hover_effect'] === 'neon' ? 'selected' : '' }}>نئون</option>
                        </select>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افکت کشویی</span>
                        <select class="pbc-select" id="pbcMenuDropdownEffect">
                            <option value="default" {{ $settings['menu_dropdown_effect'] === 'default' ? 'selected' : '' }}>پیش‌فرض</option>
                            <option value="fade-bottom" {{ $settings['menu_dropdown_effect'] === 'fade-bottom' ? 'selected' : '' }}>نمایش تدریجی از پایین</option>
                            <option value="fade-top" {{ $settings['menu_dropdown_effect'] === 'fade-top' ? 'selected' : '' }}>نمایش تدریجی از بالا</option>
                            <option value="fade-right" {{ $settings['menu_dropdown_effect'] === 'fade-right' ? 'selected' : '' }}>نمایش تدریجی از راست</option>
                            <option value="fade-left" {{ $settings['menu_dropdown_effect'] === 'fade-left' ? 'selected' : '' }}>نمایش تدریجی از چپ</option>
                            <option value="zoom-in" {{ $settings['menu_dropdown_effect'] === 'zoom-in' ? 'selected' : '' }}>بزرگ‌نمایی</option>
                            <option value="zoom-out" {{ $settings['menu_dropdown_effect'] === 'zoom-out' ? 'selected' : '' }}>کوچک‌نمایی</option>
                            <option value="diagonal-left" {{ $settings['menu_dropdown_effect'] === 'diagonal-left' ? 'selected' : '' }}>حرکت مورب به چپ</option>
                            <option value="diagonal-right" {{ $settings['menu_dropdown_effect'] === 'diagonal-right' ? 'selected' : '' }}>حرکت مورب به راست</option>
                            <option value="open-bottom" {{ $settings['menu_dropdown_effect'] === 'open-bottom' ? 'selected' : '' }}>باز شدن از پائین</option>
                            <option value="open-left" {{ $settings['menu_dropdown_effect'] === 'open-left' ? 'selected' : '' }}>باز شدن به چپ</option>
                            <option value="open-right" {{ $settings['menu_dropdown_effect'] === 'open-right' ? 'selected' : '' }}>باز شدن به راست</option>
                            <option value="fade" {{ $settings['menu_dropdown_effect'] === 'fade' ? 'selected' : '' }}>نمایش تدریجی همراه با محو</option>
                            <option value="collapse" {{ $settings['menu_dropdown_effect'] === 'collapse' ? 'selected' : '' }}>جمع کردن</option>
                        </select>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افکت منوهای داخلی</span>
                        <select class="pbc-select" id="pbcMenuInnerEffect">
                            <option value="default" {{ $settings['menu_inner_effect'] === 'default' ? 'selected' : '' }}>پیش‌فرض</option>
                            <option value="fade-bottom" {{ $settings['menu_inner_effect'] === 'fade-bottom' ? 'selected' : '' }}>نمایش تدریجی از پایین</option>
                            <option value="fade-top" {{ $settings['menu_inner_effect'] === 'fade-top' ? 'selected' : '' }}>نمایش تدریجی از بالا</option>
                            <option value="fade-right" {{ $settings['menu_inner_effect'] === 'fade-right' ? 'selected' : '' }}>نمایش تدریجی از راست</option>
                            <option value="fade-left" {{ $settings['menu_inner_effect'] === 'fade-left' ? 'selected' : '' }}>نمایش تدریجی از چپ</option>
                            <option value="zoom-in" {{ $settings['menu_inner_effect'] === 'zoom-in' ? 'selected' : '' }}>بزرگ‌نمایی</option>
                            <option value="zoom-out" {{ $settings['menu_inner_effect'] === 'zoom-out' ? 'selected' : '' }}>کوچک‌نمایی</option>
                            <option value="rotate-in" {{ $settings['menu_inner_effect'] === 'rotate-in' ? 'selected' : '' }}>چرخش به داخل</option>
                            <option value="rotate-in-fade" {{ $settings['menu_inner_effect'] === 'rotate-in-fade' ? 'selected' : '' }}>چرخش به داخل با افکت محو</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>پیشخوان اضافی سربرگ</span> <i class="fa-solid fa-table-cells-large"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>پیشخوان اضافی سربرگ</span>
                        <select class="pbc-select" id="pbcHeaderExtraDashboardSelect">{!! $renderPatternOptions($settings['header_extra_dashboard_select']) !!}</select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>بنر سربرگ</span> <i class="fa-solid fa-rectangle-ad"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>بنر بالا</span>
                        <div style="display:flex;gap:6px">
                            <select class="pbc-select" id="pbcHeaderBannerSelect">{!! $renderPatternOptions($settings['header_banner_select']) !!}</select>
                            {{-- مداد: برگه‌ی انتخاب‌شده رو در ویرایشگر آرت‌منتور (زبانه‌ی جدید) باز می‌کنه — تصمیم کاربر ۲۰۲۶-۱۰-۰۷؛
                                 وقتی آرت‌منتور غیرفعاله، صفحه‌ی ویرایش برگه؛ روی «پیش‌فرض» غیرفعال (sections/header-extra.js). --}}
                            <button type="button" class="pbc-social-icon-preview" id="pbcHeaderBannerEditBtn" data-edit-url="{{ \Illuminate\Support\Facades\Route::has('builder.edit') ? route('builder.edit', ['page' => '__ID__']) : route('admin.pages.edit', ['page' => '__ID__']) }}" style="text-decoration:none{{ str_starts_with((string) $settings['header_banner_select'], 'page:') ? '' : ';opacity:.4;cursor:not-allowed' }}" title="ویرایش بنر در آرت‌منتور" aria-disabled="{{ str_starts_with((string) $settings['header_banner_select'], 'page:') ? 'false' : 'true' }}"><i class="fa-regular fa-pen-to-square"></i></button>
                        </div>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>محتوا</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcHeaderBannerContent">{{ $settings['header_banner_content'] }}</textarea>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>همیشه نمایش داده شود؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['header_banner_always_show'] ? 'is-active' : '' }}" id="pbcHeaderBannerAlwaysShow">{{ $settings['header_banner_always_show'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون</span>
                        {{-- ✕ حذف آیکون (۲۰۲۶-۱۰-۰۷) — همون نشان قرمز پیکرهای آیکون ابزارک‌ها؛ فقط وقتی آیکون انتخاب شده --}}
                        <span style="position:relative;display:inline-flex">
                            <button type="button" class="pbc-social-icon-preview" id="pbcHeaderBannerIconPick" data-icon="{{ $settings['header_banner_icon'] }}"><i class="{{ $settings['header_banner_icon'] ?: 'fa-regular fa-image' }}"></i></button>
                            <button type="button" id="pbcHeaderBannerIconClear" title="حذف آیکون" style="position:absolute;top:-6px;right:-6px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer;padding:0{{ $settings['header_banner_icon'] ? '' : ';display:none' }}">✕</button>
                        </span>
                    </div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="header-extra-banner-icon"><i class="fa-regular fa-image"></i><span>آیکون</span></div>
                    <div class="pbc-tile" data-gse-open="header-extra-banner-top"><i class="fa-solid fa-rectangle-ad"></i><span>بنر بالا</span></div>
                </div>
            </div>
