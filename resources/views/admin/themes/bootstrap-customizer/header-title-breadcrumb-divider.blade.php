{{-- ═══ سطح ۳ — سربرگ ‹ عنوان و راهنمای مسیر (جداکننده) (Capture259) ═══
     ۶۶ کاشی (۶۵ شکل واقعی از `TITLE_DIVIDER_SHAPES` + یک «غیرفعال») — گرید فقط سمت JS ساخته می‌شه (عیناً الگوی
     `renderIconPickerGrid`)، چون داده‌ی مسیرهای SVG سمت JS زندگی می‌کنه. ۱۰۰٪ هم‌ساختار با «پاورقی ‹ جداکننده».

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb-divider.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-title-breadcrumb-divider.js
                            registerHeaderTitleDividerGseTargets() (کاشی «جداکننده»؛ همون نقطه‌ی قبلی)، headerTitleDividerDraft()
                            (spread همون جای قبلی draft)، initHeaderTitleDividerSection() (= wireDividerPicker('TitleDivider', …)
                            — همون نقطه‌ی قبلی)، initHeaderTitleDividerLivePreview() (پیام title_divider — همون نقطه‌ی قبلی).
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerTitleDividerDefaults() / headerTitleDividerRules() /
                            applyHeaderTitleDividerSettings() (grep: headerTitleDivider).
     ④ رندر سایت:          ندارد اختصاصی — موتور مشترک با «پاورقی ‹ جداکننده» (پایین)؛ جایگاهش #bsTbDividerSlot داخل
                            frontend/partials/_title_bar.blade.php (بخش «عنوان و راهنمای مسیر») + قانون `.bs-tb .bs-fdiv` در
                            _header_title_breadcrumb_styles.blade.php.
     نقاط اتصال مشترک (چندبخشی با «پاورقی ‹ جداکننده» — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialTitleDivider{,Color1,Color2,Color3,Width,Height,HeightTablet,HeightMobile} بالای bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: wireDividerPicker() (موتور انتخاب‌گر + پنل تنظیمات)، TITLE_DIVIDER_SHAPES / TITLE_DIVIDER_NAMES،
       wireWidthPair() / wireOptionalColorSwatch() / wirePillToggle()؛ CSS `.pbc-divider-*` همین فایل بلید اصلی؛
     - کنترلر: TITLE_DIVIDER_OPTIONS / TITLE_DIVIDER_TRANSFORM_OPTIONS، GSE_STYLE_KEYS (title_breadcrumb_divider_style)؛
     - سایت: bs_divider_html() در app/helpers.php (+ resources/data/divider-shapes.json و مسیر /_bsc/shapes)،
       bs_bar_gse_selectors() (#bsTitleDivider)، شاخه‌ی مشترک listener `footer_divider || title_divider` در layouts/app.blade.php.

     audit ۲۰۲۶-۱۰-۱۶: ✅ رفع شد — جداکننده روی عنوان/راهنمای مسیر می‌افتاد (absolute)؛ حالا در جریان ته نوار
     (قانون‌های `.bs-tb .bs-fdiv` در _header_title_breadcrumb_styles).

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-title-breadcrumb-divider">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>عنوان و راهنمای مسیر - جداکننده</span></div>
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">جداکننده</label>
                        <button type="button" id="pbcTitleDividerBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <span id="pbcTitleDividerBtnIcon" style="display:inline-flex;align-items:center"><i class="mdi mdi-eye-off-outline" aria-hidden="true"></i></span>
                            <span id="pbcTitleDividerBtnLabel">غیرفعال</span>
                        </button>
                        <div id="pbcTitleDividerMenu" class="pbc-layout-menu pbc-divider-menu">
                            <div class="pbc-divider-scroll">
                                <div class="pbc-divider-grid" id="pbcTitleDividerGrid"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- تنظیمات همون یک جداکننده‌ی انتخاب‌شده (Capture104) — فقط
                     وقتی یک شکل واقعی (نه «غیرفعال») انتخاب شده باشه نمایان
                     می‌شه؛ طبق تأیید صریح کاربر بعد از یک دور سؤال‌وجواب. --}}
                <div id="pbcTitleDividerSettingsBody" style="display:none">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>تبدیل</span>
                            <select class="pbc-select" id="pbcTitleDividerTransform">
                                <option value="default" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'default' ? 'selected' : '' }}>انتخاب</option>
                                <option value="top" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'top' ? 'selected' : '' }}>بالا</option>
                                <option value="top-flip" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'top-flip' ? 'selected' : '' }}>بالا قرینه افقی</option>
                                <option value="bottom" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'bottom' ? 'selected' : '' }}>پائین</option>
                                <option value="bottom-flip" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'bottom-flip' ? 'selected' : '' }}>پائین قرینه افقی</option>
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">عرض</label>
                            <input type="number" class="pb-input" id="pbcTitleDividerWidthNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcTitleDividerWidthRange" min="10" max="200" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع</label>
                            <input type="number" class="pb-input" id="pbcTitleDividerHeightNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcTitleDividerHeightRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع در تبلت</label>
                            <input type="number" class="pb-input" id="pbcTitleDividerHeightTabletNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcTitleDividerHeightTabletRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع در موبایل</label>
                            <input type="number" class="pb-input" id="pbcTitleDividerHeightMobileNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcTitleDividerHeightMobileRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۱</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcTitleDividerColor1"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۲</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcTitleDividerColor2"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۳</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcTitleDividerColor3"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>با فاصله؟</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['title_breadcrumb_divider_gap_enabled'] ? 'is-active' : '' }}" id="pbcTitleDividerGapEnabled">{{ $settings['title_breadcrumb_divider_gap_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>اولویت بالا؟</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['title_breadcrumb_divider_priority_top'] ? 'is-active' : '' }}" id="pbcTitleDividerPriorityTop">{{ $settings['title_breadcrumb_divider_priority_top'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>جداکننده</span>
                            <button type="button" class="pbc-social-icon-preview" data-gse-open="title-breadcrumb-divider-style" title="جداکننده"><i class="fa-regular fa-square"></i></button>
                        </div>
                    </div>
                </div>
            </div>
