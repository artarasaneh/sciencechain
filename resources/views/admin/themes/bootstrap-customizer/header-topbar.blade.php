{{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (نوار بالا) (Capture #93/#94) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-topbar.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-topbar.js
                            (سه ناحیه‌ی چپ/وسط/راست با سازنده‌ی مشترک createElementZoneRepeater، پیشوند 'topbar'
                            + ارسال دوباره‌ی پیش‌نمایش ناحیه‌ها بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerTopbarDefaults() / headerTopbarRules()
                            (grep: headerTopbar). ذخیره‌ی واقعی در حلقه‌ی مشترک ناحیه‌های همه‌ی نوارها در update()
                            (foreach روی header_topbar_* … footer_bottom_*) — مشترکه، جابه‌جا نشد.
     ④ داده‌ی ناحیه‌ها روی سایت: app/Support/HeaderTopbar.php (zones())
     ⑤ رندر نوار روی سایت:  resources/themes/bootstrap-classic/views/frontend/partials/_header_topbar.blade.php
                            (@include در components/theme/header.blade.php قالب)
     ⑥ تست:                 tests/Feature/CustomizerHeaderTopbarTest.php
     ⚠️ این بخش «نمونه‌ی اصلی 'topbar'» از موتور مشترک نوارهاست (نوار بالا، اصلی، نوار پائین، موبایل، پاورقی بالا/پائین).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialHeaderTopbar{Left,Center,Right} بالای bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: createElementZoneRepeater() و همه‌ی فیلدهای ۲۰ نوع المان (topbar*FieldsHtml)،
       GSE_TARGETS['topbar-*'] (کاشی‌های «طرح‌های سطر»/«طرح منو»/المان‌ها — الگوی کلون خودکار 'main-*'، 'bottombar-*'
       و …؛ selector:null از window.pbcBarGseSelectors پر می‌شه)؛
     - GSE_STYLE_KEYS کنترلر (topbar_row_*_style / topbar_menu_*_style / topbar_el_*) + bs_bar_gse_selectors() در app/helpers.php؛
     - رندر المان‌ها: bs_render_topbar_element() در app/helpers.php (مشترک همه‌ی نوارها)؛ CSS .bsc-topbar* (+ پنهان‌شدن
       نوار بالای خالی با :has) در <style> اصلی layouts/app.blade.php قالب؛
     - پیش‌نمایش سایت: شاخه‌ی regex مشترک (topbar|main|bottombar|mobilehdr|foottop|footbtm)_(left|center|right)،
       bscRenderTopbarZone()/bscRenderTopbarElement()/bscRerenderTopbarZones() در layouts/app.blade.php قالب؛
     - مصرف‌کننده‌های دیگه‌ی همین نوار: «سربرگ (چسبان)» (bsc-st-top)، «سربرگ چسبان دلخواه» (body.bsc-cs-on)،
       «الگوی دلخواه» (نوار داخل #bsHdrDefault پنهان می‌شه).

     🐛 audit ۲۰۲۶-۱۰-۱۶: نوار بالای خالی (بدون هیچ المانی) با padding خودش یک نوار خالی ۱۲px بالای همه‌ی صفحه‌ها
     می‌ساخت — حالا تا اولین المان پنهانه (CSS :has در layouts/app.blade.php قالب).

     سه ناحیه‌ی کاملاً مستقل (چپ/وسط/راست)، هرکدوم یک repeater واقعی از «المان»ها — با `createElementZoneRepeater`
     عمومی توی JS ساخته می‌شن، این‌جا فقط سه container خالی لازمه (دقیقاً مثل الگوی `#pbcSocialList`).
     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-topbar">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - نوار بالا</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcTopbarLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcTopbarLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcTopbarCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcTopbarCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcTopbarRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcTopbarRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="topbar-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="topbar-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>
