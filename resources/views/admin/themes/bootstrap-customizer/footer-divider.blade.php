{{-- ═══ سطح ۳ — پاورقی ‹ پاورقی (جداکننده) (Capture259) ═══
     ۱۰۰٪ منطبق با «عنوان و راهنمای مسیر (جداکننده)» طبق تصریح دقیق کاربر — همون ۶۶ کاشی از `TITLE_DIVIDER_SHAPES`
     مشترک (نه دیکشنری جدا) + همون پنل تنظیمات، فقط با Setting namespace مستقل (`footer_divider_*`).

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/footer-divider.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/footer-divider.js
                            registerFooterDividerGseTargets() (کاشی «جداکننده»؛ همون نقطه‌ی قبلی)، footerDividerDraft()
                            (spread همون جای قبلی draft)، initFooterDividerSection() (= wireDividerPicker('FooterDivider', …)
                            — همون نقطه‌ی قبلی)، initFooterDividerLivePreview() (پیام footer_divider — همون نقطه‌ی قبلی)،
                            resendFooterDividerPreview() (بلوک iframe load).
     ③ ذخیره (PHP):         BootstrapCustomizerController — footerDividerDefaults() / footerDividerRules() /
                            applyFooterDividerSettings() (grep: footerDivider).
     ④ رندر سایت:          ندارد اختصاصی — موتور مشترک با «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» (پایین)؛
                            جایگاهش #bsFooterDividerSlot بالای frontend/partials/_footer.blade.php قالب.
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialFooterDivider{,Color1,Color2,Color3,Width,Height,HeightTablet,HeightMobile} بالای bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: wireDividerPicker() (موتور انتخاب‌گر + پنل تنظیمات)، TITLE_DIVIDER_SHAPES / TITLE_DIVIDER_NAMES،
       wireWidthPair() / wireOptionalColorSwatch() / wirePillToggle()؛ CSS `.pbc-divider-*` همین فایل بلید اصلی؛
     - کنترلر: TITLE_DIVIDER_OPTIONS / TITLE_DIVIDER_TRANSFORM_OPTIONS، GSE_STYLE_KEYS (footer_divider_style)؛
     - سایت: selector کاشی GSE (`footer_divider_style` ⇒ #bsFooterDivider) در bs_bar_gse_selectors()؛
       bs_divider_html() / bs_divider_responsive_css() در app/helpers.php (+ resources/data/divider-shapes.json و
       مسیر /_bsc/shapes)، CSS `.bs-fdiv` در layouts/app.blade.php، شاخه‌ی مشترک listener `footer_divider || title_divider`
       در layouts/app.blade.php قالب.

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="footer-divider">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - جداکننده</span></div>
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">جداکننده</label>
                        <button type="button" id="pbcFooterDividerBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <span id="pbcFooterDividerBtnIcon" style="display:inline-flex;align-items:center"><i class="mdi mdi-eye-off-outline" aria-hidden="true"></i></span>
                            <span id="pbcFooterDividerBtnLabel">غیرفعال</span>
                        </button>
                        <div id="pbcFooterDividerMenu" class="pbc-layout-menu pbc-divider-menu">
                            <div class="pbc-divider-scroll">
                                <div class="pbc-divider-grid" id="pbcFooterDividerGrid"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="pbcFooterDividerSettingsBody" style="display:none">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>تبدیل</span>
                            <select class="pbc-select" id="pbcFooterDividerTransform">
                                <option value="default" {{ ($settings['footer_divider_transform'] ?? 'default') === 'default' ? 'selected' : '' }}>انتخاب</option>
                                <option value="top" {{ ($settings['footer_divider_transform'] ?? 'default') === 'top' ? 'selected' : '' }}>بالا</option>
                                <option value="top-flip" {{ ($settings['footer_divider_transform'] ?? 'default') === 'top-flip' ? 'selected' : '' }}>بالا قرینه افقی</option>
                                <option value="bottom" {{ ($settings['footer_divider_transform'] ?? 'default') === 'bottom' ? 'selected' : '' }}>پائین</option>
                                <option value="bottom-flip" {{ ($settings['footer_divider_transform'] ?? 'default') === 'bottom-flip' ? 'selected' : '' }}>پائین قرینه افقی</option>
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">عرض</label>
                            <input type="number" class="pb-input" id="pbcFooterDividerWidthNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcFooterDividerWidthRange" min="10" max="200" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع</label>
                            <input type="number" class="pb-input" id="pbcFooterDividerHeightNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcFooterDividerHeightRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع در تبلت</label>
                            <input type="number" class="pb-input" id="pbcFooterDividerHeightTabletNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcFooterDividerHeightTabletRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع در موبایل</label>
                            <input type="number" class="pb-input" id="pbcFooterDividerHeightMobileNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcFooterDividerHeightMobileRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۱</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcFooterDividerColor1"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۲</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcFooterDividerColor2"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۳</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcFooterDividerColor3"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>با فاصله؟</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['footer_divider_gap_enabled'] ? 'is-active' : '' }}" id="pbcFooterDividerGapEnabled">{{ $settings['footer_divider_gap_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>اولویت بالا؟</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['footer_divider_priority_top'] ? 'is-active' : '' }}" id="pbcFooterDividerPriorityTop">{{ $settings['footer_divider_priority_top'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>جداکننده</span>
                            <button type="button" class="pbc-social-icon-preview" data-gse-open="footer-divider-style" title="جداکننده"><i class="fa-regular fa-square"></i></button>
                        </div>
                    </div>
                    {{-- (تصمیم کاربر ۲۰۲۶-۱۰-۱۶) پاورقی آرت‌منتوری: پس‌زمینه روی کانتینرهاست نه خودِ <footer> ⇒ شکل (زیر محتوا) پشتشون
                         پنهان می‌مونه مگر «اولویت بالا؟» روشن باشه — فقط راهنما --}}
                    @if ($settings['footer_divider_builder_footer'])
                        <p class="pbc-info-note">پاورقی سایت با آرت‌منتور ساخته شده و پس‌زمینه‌اش روی کانتینرهاست؛ برای دیده شدن جداکننده «اولویت بالا؟» را فعال کنید.</p>
                    @endif
                </div>
            </div>
