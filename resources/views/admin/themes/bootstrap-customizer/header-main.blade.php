{{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (اصلی) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-main.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-main.js
                            (سه ناحیه‌ی چپ/وسط/راست با سازنده‌ی مشترک createElementZoneRepeater، پیشوند 'main')
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerMainDefaults() / headerMainRules()
                            (grep: headerMain). ذخیره‌ی واقعی در حلقه‌ی مشترک ناحیه‌های همه‌ی نوارها در update()
                            (foreach روی header_topbar_* … footer_bottom_*) — مشترکه، جابه‌جا نشد.
     ⚠️ این بخش «نمونه‌ی 'main'» از موتور مشترک نوارهاست (نوار بالا، اصلی، نوار پائین، موبایل، پاورقی بالا/پائین).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialHeaderMain{Left,Center,Right} بالای bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: createElementZoneRepeater() و همه‌ی فیلدهای ۲۰ نوع المان (topbar*FieldsHtml)،
       حلقه‌ی کلون خودکار GSE_TARGETS['topbar-*'] → 'main-*' (۶۹ کاشی «طرح‌های سطر»/«طرح منو»/المان‌ها)؛
     - GSE_STYLE_KEYS کنترلر (main_row_*_style / main_menu_*_style / main_el_*)؛
     - رندر سایت: bs_render_bar('header_main', 'main') + دکمه‌ی منوی .bsc-main-toggler در components/theme/header.blade.php
       قالب، bs_render_bar()/bs_render_topbar_element()/bs_bar_gse_selectors() در app/helpers.php؛
     - «یک سربرگ در هر عرض» (🐛 audit ۲۰۲۶-۱۰-۱۶ — قبلاً با نوار اصلی + نوار موبایل سربرگ دوتایی بود): قواعد CSS :has
       کنار .bsc-topbar در <style> اصلی layouts/app.blade.php قالب (نوار اصلی ⇒ navbar پنهان؛ زیر lg نوار موبایل ⇒ نوار
       اصلی و دکمه‌ش پنهان؛ دکمه‌ی هر نوار فقط با المان) — روی سایت و پیش‌نمایش زنده یکسان؛
     - پیش‌نمایش سایت: شاخه‌ی regex مشترک (topbar|main|bottombar|mobilehdr|foottop|footbtm)_(left|center|right)،
       bscEnsureBarZone() (حالا با همون دکمه‌ی منوی رندر سرور)/bscBarVisibility()/bscRenderTopbarElement() در
       layouts/app.blade.php قالب.

     یافته‌ی ۱ audit ۲۰۲۶-۱۰-۰۷ رفع شد: پیش‌نمایش زنده‌ی ناحیه‌های همه‌ی نوارها (نه فقط topbar_*) حالا در
     بلوک iframe load دوباره ارسال می‌شه (حلقه‌ی موتور مشترک در bootstrap-customizer.js، کنار topbar_*).
     یافته‌ی ۲ هم رفع شد: bs_render_bar() (موتور مشترک) حالا مثل نوار بالا و پیش‌نمایش زنده نام سایت رو از
     bs_site_title() می‌گیره (قبلاً site_name()).

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-main">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - اصلی</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcHeaderMainLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderMainLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcHeaderMainCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderMainCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcHeaderMainRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderMainRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="main-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="main-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="main-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="main-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="main-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="main-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>
