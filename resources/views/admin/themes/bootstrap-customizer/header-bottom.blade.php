{{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (نوار پائین) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-bottom.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-bottom.js
                            (سه ناحیه‌ی چپ/وسط/راست با سازنده‌ی مشترک createElementZoneRepeater، پیشوند 'bottombar')
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerBottomDefaults() / headerBottomRules()
                            (grep: headerBottom). ذخیره‌ی واقعی در حلقه‌ی مشترک ناحیه‌های همه‌ی نوارها در update()
                            (foreach روی header_topbar_* … footer_bottom_*) — مشترکه، جابه‌جا نشد.
     ⚠️ این بخش «نمونه‌ی 'bottombar'» از موتور مشترک نوارهاست (نوار بالا، اصلی، نوار پائین، موبایل، پاورقی بالا/پائین).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialHeaderBottom{Left,Center,Right} بالای bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: createElementZoneRepeater() و همه‌ی فیلدهای ۲۰ نوع المان (topbar*FieldsHtml)،
       حلقه‌ی کلون خودکار GSE_TARGETS['topbar-*'] → 'bottombar-*' (۶۹ کاشی «طرح‌های سطر»/«طرح منو»/المان‌ها)،
       حلقه‌ی resend ناحیه‌های همه‌ی نوارها در بلوک iframe load ([['bottombar', 'header_bottom'], …])؛
     - GSE_STYLE_KEYS کنترلر (bottombar_row_*_style / bottombar_menu_*_style / bottombar_el_*)؛
     - رندر سایت: bs_render_bar('header_bottom', 'bottombar') در components/theme/header.blade.php قالب
       (بعد از </header> و #bsMobAfter)، bs_render_bar()/bs_render_topbar_element()/bs_bar_gse_selectors()
       در app/helpers.php؛
     - پیش‌نمایش سایت: شاخه‌ی regex مشترک (topbar|main|bottombar|mobilehdr|foottop|footbtm)_(left|center|right)،
       bscEnsureBarZone()/bscBarVisibility()/bscRenderTopbarElement() در layouts/app.blade.php قالب؛
     - رفتار موبایل (تصمیم کاربر ۲۰۲۶-۱۰-۱۶): زیر lg، اگه «سربرگ موبایل» المان داشته باشه این نوار پنهان می‌شه — قاعده‌ی
       CSS :has کنار .bsc-topbar در <style> اصلی layouts/app.blade.php قالب (سایت و پیش‌نمایش زنده یکسان)؛
     - گزینه‌های «نوار پائین» در دراپ‌داون «سربرگ چسبان» (bottombar-sticky / bottombar-plus-main /
       topbar-plus-bottombar) مال بخش «سربرگ (چسبان)»‌اند، نه این بخش.

     یافته‌ی audit ۲۰۲۶-۱۰-۰۷ رفع شد: bscEnsureBarZone('bottombar') (موتور مشترک، layouts/app.blade.php قالب)
     حالا مثل رندر واقعی سایت نوار رو بعد از #bsMobAfter می‌سازه (قبلاً بلافاصله بعد از <header>).

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-bottom">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - نوار پائین</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcHeaderBottomLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderBottomLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcHeaderBottomCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderBottomCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcHeaderBottomRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderBottomRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="bottombar-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="bottombar-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>
