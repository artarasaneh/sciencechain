{{-- ═══ سطح ۳ — سربرگ ‹ شبکه‌های اجتماعی (Capture #217/#218/#219) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-social.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-social.js
                            (کاشی‌های GSE + کلیدهای draft + repeater پنل + سه دراپ‌داون + ارسال پیش‌نمایش لیست)
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerSocialDefaults() / headerSocialRules() /
                            applyHeaderSocialSettings() + ثابت‌های HEADER_SOCIAL_HOVER_EFFECTS /
                            HEADER_SOCIAL_COLOR_MODES / HEADER_SOCIAL_HINT_POSITIONS
                            (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: headerSocial) + uploadHeaderSocialImage()
                            (route …/customizer/social-image در routes/web.php)
     ④ داده‌ی شبکه‌ها روی سایت: app/Support/HeaderSocial.php (networks()) + storeImage() — آپلود واقعی «تصویر»
                            با کوچک‌سازی خودکار (مشترک با لوگو: app/Support/BrandingImageUpload.php +
                            resources/js/bootstrap-customizer/branding-image-upload.js)
     ⑤ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_header_social_preview.blade.php
     ⑥ تست:                 tests/Feature/BootstrapThemeRenderTest.php (المان social نوار بالا) + CustomizerHeaderSocialTest.php
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     window.pbcInitialHeaderSocialNetworks در <script> بالای bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ انتخاب‌گر آیکون مشترک openIconPicker() در
     bootstrap-customizer.js؛ کلیدهای social_icons_style/social_container_style در GSE_STYLE_KEYS کنترلر.
     مصرف‌کننده‌های سایت (متعلق به بخش‌های دیگه، از ④ می‌خونن): المان «شبکه‌های اجتماعی» نوار بالا —
     bs_render_topbar_element() در app/helpers.php + آینه‌ی JS bscRenderTopbarElement() و
     @include ⑤ و شاخه‌ی header_social_networks در listener پیام‌های layouts/app.blade.php قالب (بازرندر فقط ناحیه‌های
     دارای المان social: bscRerenderTopbarZones(['social']))؛ آیکون‌های پایین منوی موبایل: داده در
     components/theme/header.blade.php، markup در frontend/partials/_header_mobile_offcanvas_below.blade.php قالب.

     رفتار واقعی (تصمیم کاربر ۲۰۲۶-۱۰-۰۶، همه روی نوار بالا + منوی موبایل، با پیش‌نمایش زنده):
     «آیکون‌ها در هاور» = کلاس body.bs-sh-* (۱۳ افکت)، «حالت رنگ» = body.bs-sc-* با سیستم
     bs-share-mode-* (در منوی موبایل، تنظیم خودِ موبایل اولویت داره — فقط روی «پیش‌فرض» این
     اعمال می‌شه)، «متن راهنما» = تولتیپ Bootstrap نام شبکه (پیش‌فرض = پائین؛ اگه جا نباشه
     Bootstrap خودکار جهت دیگه‌ای انتخاب می‌کنه)، کاشی‌ها = سلکتور هر دو جا.
     ⑦ CSS افکت‌ها/حالت رنگ: resources/themes/bootstrap-classic/views/frontend/partials/_header_social_styles.blade.php
     (@include داخل <style> اصلی layouts/app.blade.php)؛ کلاس‌های body از HeaderSocial::bodyClasses()
     در تگ <body> همون لایوت؛ کلاس حالت رنگ منوی موبایل از HeaderSocial::mobileModeClass()
     در header.blade.php و آینه‌ی JS bscSocialMobileMode() در شاخه‌ی mobile_offcanvas لایوت.

     اولین repeater واقعیِ چندآیتمی این پنل — لیست کاملاً
     داینامیک با JS ساخته می‌شه (`#pbcSocialList` خالی شروع
     می‌شه)، نه با یک @foreach سمت سرور، چون add/remove/
     duplicate/collapse/drag همه باید بدون رفرش صفحه کار کنن.
     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-social">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>شبکه‌های اجتماعی</span></div>

                <div class="pbc-field">
                    <div id="pbcSocialList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcSocialAddBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
                </div>
                <script>window.pbcHeaderSocialImageUploadUrl = @json(route('admin.themes.bootstrap.customizer.social-image'));</script>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون‌ها در هاور</span>
                        <select class="pbc-select" id="pbcSocialHoverEffect">
                            @foreach ([
                                'disabled' => '~ غیرفعال ~', 'zoom-in' => 'بزرگ نمایی', 'zoom-out' => 'کوچک نمایی',
                                'bottom-to-top' => 'پائین به بالا', 'top-to-bottom' => 'بالا به پائین',
                                'right-to-left' => 'راست به چپ', 'left-to-right' => 'چپ به راست', 'rotate' => 'چرخش',
                                'shake-infinite' => 'لرزش بی‌نهایت', 'blink-infinite' => 'چشمک‌زن بی‌نهایت',
                                'fast-hit' => 'ضربه سریع', 'rotate-horizontal' => 'چرخیدن افقی', 'rotate-vertical' => 'چرخیدن عمودی',
                            ] as $hvVal => $hvLabel)
                                <option value="{{ $hvVal }}" {{ $settings['header_social_hover_effect'] === $hvVal ? 'selected' : '' }}>{{ $hvLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>حالت رنگ</span>
                        <select class="pbc-select" id="pbcSocialColorMode">
                            @foreach ([
                                'default' => '~ پیش‌فرض ~', 'primary' => 'رنگ اصلی', 'primary-hover' => 'رنگ‌های اصلی در هاور',
                                'primary-bg' => 'رنگ اصلی پس‌زمینه', 'primary-bg-hover' => 'رنگ اصلی پس‌زمینه در هاور',
                            ] as $cmVal => $cmLabel)
                                <option value="{{ $cmVal }}" {{ $settings['header_social_color_mode'] === $cmVal ? 'selected' : '' }}>{{ $cmLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>متن راهنما</span>
                        <select class="pbc-select" id="pbcSocialHintPosition">
                            @foreach (['default' => '~ پیش‌فرض ~', 'top' => 'بالا', 'bottom' => 'پائین', 'right' => 'راست', 'left' => 'چپ'] as $hpVal => $hpLabel)
                                <option value="{{ $hpVal }}" {{ $settings['header_social_hint_position'] === $hpVal ? 'selected' : '' }}>{{ $hpLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="pbc-field-hint">در حالت پیش‌فرض، نام شبکه اجتماعی پائین آیکون نوشته می‌شود.</p>
                </div>

                <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="social-icons"><i class="fa-solid fa-share-nodes"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="social-container"><i class="fa-regular fa-image"></i><span>کانتینر</span></div>
                </div>
            </div>
