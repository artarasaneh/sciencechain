{{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (موبایل) (Capture98) ═══
     «قبل/بعد از سربرگ» عیناً `$renderPatternOptions` (تعریف‌شده در bootstrap-customizer.blade.php،
     مشترک با «الگوی دلخواه») رو reuse می‌کنن؛ سه ناحیه‌ی «اجزای سربرگ موبایل» عیناً کپی «نوار بالا» با
     zonePrefix مستقل `mobilehdr` (نمونه‌ی 'mobilehdr' موتور مشترک نوارها).

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-mobile.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-mobile.js
                            registerHeaderMobileGseTargets() (۳ برچسب «چپ‌چین/راست‌چین/وسط‌چین» + ۸ کاشی Offcanvas؛
                            همون نقطه‌ی قبلی بعد از حلقه‌ی کلون GSE)، headerMobileDraft() (spread همون جای قبلی draft)،
                            initHeaderMobileSection() (listenerهای پنل + پیش‌نمایش زنده — همون نقطه‌ی قبلی)،
                            initHeaderMobileZones() (سه ناحیه با createElementZoneRepeater — همون نقطه‌ی قبلی).
                            resendHeaderMobilePreview() (قبل/بعد + منوی کشویی — در بلوک iframe load).
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerMobileDefaults() / headerMobileRules() /
                            applyHeaderMobileSettings() (grep: headerMobile / HeaderMobile)؛ ثابت
                            MOBILE_BELOW_COLOR_MODE_OPTIONS بالای همون کنترلر. ذخیره‌ی سه ناحیه در حلقه‌ی مشترک
                            ناحیه‌های همه‌ی نوارها در update() (جابه‌جا نشد).
     ④ رندر سایت:          app/Support/HeaderMobile.php (برگه‌ی قبل/بعد + ۵ تنظیم منوی کشویی)؛
                            resources/themes/bootstrap-classic/views/frontend/partials/_header_mobile_offcanvas_above.blade.php
                            و _header_mobile_offcanvas_below.blade.php (markup بخش بالایی/زیرین منوی کشویی موبایل)
     ⑤ پیش‌نمایش سایت:     resources/themes/bootstrap-classic/views/frontend/partials/_header_mobile_preview.blade.php
                            (bscHeaderMobileOffcanvasPreview / bscHeaderMobilePatternPreview — داخل <script> اصلی لایوت،
                            شاخه‌های listener 'mobile_offcanvas' / 'mobile_header_pattern' هر کدوم یک خط).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialMobileHeader{Left,Center,Right} و $renderPatternOptions در bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: wirePillToggle() (کمکی مشترک ۵۰+ فراخوانی — به‌صورت پارامتر)، createElementZoneRepeater()
       و فیلدهای ۲۰ نوع المان، کلون خودکار GSE_TARGETS['topbar-*'] → 'mobilehdr-*'، حلقه‌ی resend ناحیه‌های نوارها
       در بلوک iframe load؛
     - GSE_STYLE_KEYS کنترلر (mobilehdr_* / mobile_above_* / mobile_below_*)؛ bs_bar_gse_selectors() در app/helpers.php
       (سلکتورهای mobilehdr_* و mobile_above_* / mobile_below_*)؛
     - رندر سایت در components/theme/header.blade.php قالب: bs_render_bar('mobile_header', 'mobilehdr') (نوار موبایل
       داخل <header>)، #bsMobBefore/#bsMobAfter، و بقیه‌ی منوی کشویی #bsMobileMenu (فهرست منو، سبد خرید)؛
       فرم جستجوی بخش بالایی با App\Support\HeaderSearchForm (تأخیر رندر) و شبکه‌های اجتماعی بخش زیرین با
       App\Support\HeaderSocial (شبکه‌ها + حالت رنگ؛ BSC_MM_COLOR_MODE / bscSocialMobileMode در
       _header_social_preview.blade.php)؛
     - پیش‌نمایش سایت: شاخه‌ی regex مشترک ناحیه‌ها، BSC_PAGE_URL.

     یافته‌های audit ۲۰۲۶-۱۰-۰۷ (جزئیات در CHANGELOG-ARCHIVE.md):
     ۱. ✅ رفع شد: resendHeaderMobilePreview() در بلوک iframe load (قبل/بعد از سربرگ + منوی کشویی).
     ۲. Honest Gap: کاشی «آیکون جستجو» (mobile_above_search_icon_style) نه سلکتوری در bs_bar_gse_selectors()
        داره نه فرم جستجوی منوی کشویی اصلاً آیکونی داره — فقط ذخیره می‌شه.

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-mobile">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - موبایل</span></div>

                <div style="display:flex;gap:10px;margin-bottom:12px">
                    <div style="flex:1">
                        <div class="pbc-field-hint" style="margin:0 0 4px">قبل از سربرگ</div>
                        <select class="pbc-select" style="width:100%" id="pbcMobileHeaderBefore">{!! $renderPatternOptions($settings['mobile_header_before']) !!}</select>
                    </div>
                    <div style="flex:1">
                        <div class="pbc-field-hint" style="margin:0 0 4px">بعد از سربرگ</div>
                        <select class="pbc-select" style="width:100%" id="pbcMobileHeaderAfter">{!! $renderPatternOptions($settings['mobile_header_after']) !!}</select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>اجزای سربرگ موبایل</span> <i class="fa-solid fa-mobile-screen-button"></i></div>

                <div class="pbc-field">
                    <div id="pbcMobileHeaderLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcMobileHeaderLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcMobileHeaderCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcMobileHeaderCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن وسط چین</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcMobileHeaderRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcMobileHeaderRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن راست</button>
                </div>

                <div class="pbc-section-bar"><span>طرح های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-left"><i class="fa-solid fa-align-left"></i><span>چپ‌چین</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-right"><i class="fa-solid fa-align-right"></i><span>راست‌چین</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-center"><i class="fa-solid fa-align-center"></i><span>وسط‌چین</span></div>
                </div>

                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>

                <div class="pbc-section-bar"><span>منوی کشویی Offcanvas بالایی</span> <i class="fa-solid fa-window-restore"></i></div>
                <div style="display:flex;gap:10px;margin-bottom:12px">
                    <div style="flex:1">
                        <div class="pbc-field-hint" style="margin:0 0 4px">فرم جستجو</div>
                        <button type="button" class="pbc-toggle-pill {{ $settings['mobile_above_search_form_enabled'] ? 'is-active' : '' }}" style="width:100%" id="pbcMobileAboveSearchFormEnabled">{{ $settings['mobile_above_search_form_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                    <div style="flex:1">
                        <div class="pbc-field-hint" style="margin:0 0 4px">حساب کاربری</div>
                        <button type="button" class="pbc-toggle-pill {{ $settings['mobile_above_account_enabled'] ? 'is-active' : '' }}" style="width:100%" id="pbcMobileAboveAccountEnabled">{{ $settings['mobile_above_account_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobile-above-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="mobile-above-account-icon"><i class="fa-regular fa-user"></i><span>تصویر یا آیکون حساب کاربری</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobile-above-search-input"><i class="fa-regular fa-square"></i><span>ورودی جستجو</span></div>
                    <div class="pbc-tile" data-gse-open="mobile-above-search-icon"><i class="fa-solid fa-magnifying-glass"></i><span>آیکون جستجو</span></div>
                </div>

                <div class="pbc-section-bar"><span>منوی کشویی Offcanvas زیرین</span> <i class="fa-solid fa-window-restore"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>شبکه‌های اجتماعی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['mobile_below_social_enabled'] ? 'is-active' : '' }}" id="pbcMobileBelowSocialEnabled">{{ $settings['mobile_below_social_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>حالت رنگ</span>
                        <select class="pbc-select" id="pbcMobileBelowColorMode">
                            <option value="default" {{ $settings['mobile_below_color_mode'] === 'default' ? 'selected' : '' }}>پیش‌فرض</option>
                            <option value="disabled" {{ $settings['mobile_below_color_mode'] === 'disabled' ? 'selected' : '' }}>غیرفعال</option>
                            <option value="primary" {{ $settings['mobile_below_color_mode'] === 'primary' ? 'selected' : '' }}>رنگ اصلی</option>
                            <option value="primary-bg" {{ $settings['mobile_below_color_mode'] === 'primary-bg' ? 'selected' : '' }}>رنگ اصلی پس‌زمینه</option>
                            <option value="primary-hover" {{ $settings['mobile_below_color_mode'] === 'primary-hover' ? 'selected' : '' }}>رنگ‌های اصلی در هاور</option>
                            <option value="primary-bg-hover" {{ $settings['mobile_below_color_mode'] === 'primary-bg-hover' ? 'selected' : '' }}>رنگ‌های اصلی پس‌زمینه در هاور</option>
                        </select>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>متن دلخواه</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcMobileBelowCustomText">{{ $settings['mobile_below_custom_text'] }}</textarea>
                    </div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobile-below-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="mobile-below-text-style"><i class="fa-solid fa-font"></i><span>طرح متن</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobile-below-social"><i class="fa-solid fa-share-nodes"></i><span>شبکه‌های اجتماعی</span></div>
                    <div class="pbc-tile" data-gse-open="mobile-below-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                </div>
            </div>
