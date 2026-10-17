{{-- ═══ سطح ۳ — سربرگ ‹ ثابت (ناوبری موبایل) (Capture100/101/102) ═══
     «موارد» و «منوهای داخلی» هر دو repeaterِ داینامیک JS‌ان (لیست خالی شروع می‌شه)، عیناً همون معماری `#pbcSocialList`.

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-mobile-nav.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-mobile-nav.js
                            registerHeaderMobileNavGseTargets() (۷ کاشی؛ همون نقطه‌ی قبلی بعد از «تنظیمات بیشتر»)،
                            headerMobileNavDraft() (spread همون جای قبلی draft)، initHeaderMobileNavSection() (سوییچ اصلی +
                            عنوان آیتم‌ها + شکل منوی فعال — همون نقطه‌ی قبلی)، initHeaderMobileNavPreviewAndLists()
                            (پیش‌نمایش زنده + منوی بزرگ‌شونده + دو repeater «موارد»/«منوهای داخلی» — همون نقطه‌ی قبلی).
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerMobileNavDefaults() / headerMobileNavRules() /
                            applyHeaderMobileNavSettings() (grep: headerMobileNav / HeaderMobileNav)؛ ثابت‌های
                            MOBILE_NAV_*_OPTIONS بالای همون کنترلر.
     ④ رندر سایت:          app/Support/HeaderMobileNav.php (داده‌ی ۹ تنظیم)؛
                            resources/themes/bootstrap-classic/views/frontend/partials/_mobile_nav.blade.php (markup نوار)،
                            _header_mobile_nav_styles.blade.php (CSS)، _header_mobile_nav_scripts.blade.php (باز/بسته‌شدن
                            منوی داخلی)؛ تأخیر رندر: App\Support\MobileStickyNav + _mobile_nav_assets.blade.php (بخش «سرعت و
                            عملکرد ‹ ناوبری ثابت موبایل»).
     ⑤ پیش‌نمایش سایت:     resources/themes/bootstrap-classic/views/frontend/partials/_header_mobile_nav_preview.blade.php
                            (bscHeaderMobileNavPreview — داخل <script> اصلی لایوت؛ شاخه‌ی listener 'mobile_nav' یک خط).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialMobileNav{Items,Inner,ExpandIconSize} بالای bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: wirePillToggle()، wireWidthPair()، openIconPicker()، escapeHtml()، pbcImageTooBig()، Sortable
       (کمکی‌ها/کتابخونه‌های مشترک — به‌صورت پارامتر)؛ window.sendMobileNavPreview (سراسری، همون قبلی)؛
     - GSE_STYLE_KEYS کنترلر (mobile_nav_*_style)؛ bs_bar_gse_selectors() در app/helpers.php (سلکتورهای mobile_nav_*)؛
     - include `_mobile_nav` در layouts/app.blade.php؛ bscEscapeHtml پیش‌نمایش.

     یافته‌های audit ۲۰۲۶-۱۰-۰۷ رفع شد:
     ۱. ✅ پیش‌نمایش زنده در بلوک iframe load دوباره ارسال می‌شه (resendHeaderMobileNavPreview) — با ناوبری آیفریم گم نمی‌شه.
     ۲. ✅ دکمه‌ی ✕ حذف آیکون «باز شدن» (#pbcMobileNavExpandIconClear) — برگشت به پیش‌فرض fa-solid fa-bars.

     یافته‌های audit دوم ۲۰۲۶-۱۰-۱۶:
     ۳. ✅ «تصویر» آیتم‌ها: آپلود واقعی با کوچک‌سازی (۲۵۶px) — uploadHeaderMobileNavImage() کنترلر + HeaderMobileNav::storeImage()
        + route …/customizer/mobile-nav-image (به‌جای data-URI با سقف ~۳۰KB؛ همون تصمیم کاربر برای لوگو/شبکه‌های اجتماعی).
     ۴. ✅ ارتفاع واقعی نوار ⇒ --bs-mn-h (_header_mobile_nav_scripts): فاصله‌ی پائین صفحه + «برو بالا»/«تماس سریع»/دکمه‌ی کوکی/
        نوار خرید چسبان محصول بالای نوار (قبلاً ۶۴px ثابت و این دکمه‌ها زیر نوار پنهان).
     ۵. ✅ دکمه‌ی «گسترش» فقط با «منوی داخلی» (قبلاً کادر خالی باز می‌کرد) + aria-label/aria-expanded؛ لینک فقط‌آیکون aria-label.
     ۶. ✅ آیتم/منوی داخلی بی‌لینک بدون href (قبلاً href="#" صفحه رو بالا می‌برد) — مثل «شبکه‌های اجتماعی».

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-fixed-mobile-nav">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>ثابت - ناوبری موبایل</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>منو ثابت موبایل</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['mobile_nav_enabled'] ? 'is-active' : '' }}" id="pbcMobileNavEnabled">{{ $settings['mobile_nav_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div id="pbcMobileNavBody" style="{{ $settings['mobile_nav_enabled'] ? '' : 'display:none' }}">
                    <script>window.pbcHeaderMobileNavImageUploadUrl = @json(route('admin.themes.bootstrap.customizer.mobile-nav-image'));</script>
                    <div class="pbc-field">
                        <div id="pbcMobileNavItemsList"></div>
                        <button type="button" class="pbc-btn-add" id="pbcMobileNavItemsAddBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
                    </div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>عنوان آیتم‌ها</span>
                            <select class="pbc-select" id="pbcMobileNavItemsTitleMode">
                                <option value="disabled" {{ $settings['mobile_nav_items_title_mode'] === 'disabled' ? 'selected' : '' }}>غیرفعال</option>
                                <option value="block" {{ $settings['mobile_nav_items_title_mode'] === 'block' ? 'selected' : '' }}>بلوک</option>
                                <option value="inline" {{ $settings['mobile_nav_items_title_mode'] === 'inline' ? 'selected' : '' }}>درون خط</option>
                            </select>
                        </div>
                    </div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>شکل منوی فعال</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['mobile_nav_active_style_enabled'] ? 'is-active' : '' }}" id="pbcMobileNavActiveStyleEnabled">{{ $settings['mobile_nav_active_style_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>

                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="mobile-nav-links"><i class="fa-solid fa-link"></i><span>لینک‌ها</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    </div>

                    <div class="pbc-section-bar"><span>منوی ویژه‌ی قابل گسترش</span> <i class="fa-solid fa-bars"></i></div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>منوی بزرگ‌شونده</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['mobile_nav_expand_enabled'] ? 'is-active' : '' }}" id="pbcMobileNavExpandEnabled">{{ $settings['mobile_nav_expand_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>

                    <div id="pbcMobileNavExpandBody" style="{{ $settings['mobile_nav_expand_enabled'] ? '' : 'display:none' }}">
                        <div class="pbc-field">
                            <div class="pbc-field-label">
                                <span>آیکون</span>
                                <span style="position:relative;display:inline-flex">
                                    <button type="button" class="pbc-social-icon-preview" id="pbcMobileNavExpandIconPick" data-icon="{{ $settings['mobile_nav_expand_icon'] }}"><i class="{{ $settings['mobile_nav_expand_icon'] ?: 'fa-regular fa-image' }}"></i></button>
                                    <button type="button" id="pbcMobileNavExpandIconClear" title="حذف آیکون (برگشت به پیش‌فرض)" style="position:absolute;top:-6px;right:-6px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer;padding:0{{ $settings['mobile_nav_expand_icon'] ? '' : ';display:none' }}">✕</button>
                                </span>
                            </div>
                        </div>
                        <div class="pbc-field">
                            <div class="pbc-field-label">
                                <span>مکان قرار گرفتن آیکون</span>
                                <select class="pbc-select" id="pbcMobileNavExpandIconPosition">
                                    @foreach ([1,2,3,4,5] as $posN)
                                        <option value="{{ $posN }}" {{ (string) $settings['mobile_nav_expand_icon_position'] === (string) $posN ? 'selected' : '' }}>{{ $posN }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        {{-- ⚠️ تفسیر گزارش‌شده: عکس مرجع یک ردیف عدد+اسلایدر بدون
                             لیبل واضح بعد از «مکان قرار گرفتن آیکون» نشون می‌داد؛
                             با توجه به موقعیت و شکل (دقیقاً الگوی همیشگیِ
                             عدد+اسلایدر برای فیلدهای اندازه)، «اندازه آیکون»
                             تفسیر شد — صریحاً توسط کاربر تأیید نشده. --}}
                        <div class="pbc-field">
                            <div style="display:flex;align-items:center;justify-content:space-between">
                                <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">اندازه آیکون</label>
                                <input type="number" class="pb-input" id="pbcMobileNavExpandIconSizeNum" style="width:70px;flex:none" min="8" max="200">
                            </div>
                            <input type="range" class="pb-slider" id="pbcMobileNavExpandIconSizeRange" min="8" max="80" step="1" style="width:100%;margin-top:8px">
                        </div>
                    </div>

                    <div class="pbc-field">
                        <div id="pbcMobileNavInnerList"></div>
                        <button type="button" class="pbc-btn-add" id="pbcMobileNavInnerAddBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
                    </div>

                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="mobile-nav-inner-icon"><i class="fa-regular fa-image"></i><span>آیکون</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-inner-menu"><i class="fa-solid fa-bars"></i><span>منو</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-inner-items"><i class="fa-solid fa-list"></i><span>موارد منو</span></div>
                    </div>
                </div>
            </div>
