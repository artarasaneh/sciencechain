{{-- ═══ سطح ۳ — پاورقی ‹ پاورقی (نوار بالا) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/footer-top.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/footer-top.js
                            (سه ناحیه‌ی چپ/وسط/راست با سازنده‌ی مشترک createElementZoneRepeater، پیشوند 'foottop')
     ③ ذخیره (PHP):         BootstrapCustomizerController — footerTopDefaults() / footerTopRules()
                            (grep: footerTop). ذخیره‌ی واقعی در حلقه‌ی مشترک ناحیه‌های همه‌ی نوارها در update()
                            (foreach روی header_topbar_* … footer_bottom_*) — مشترکه، جابه‌جا نشد.
     ⚠️ این بخش «نمونه‌ی 'foottop'» از موتور مشترک نوارهاست (نوار بالا، اصلی، نوار پائین، موبایل، پاورقی بالا/پائین).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialFooterTop{Left,Center,Right} بالای bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: createElementZoneRepeater() و همه‌ی فیلدهای ۲۰ نوع المان (topbar*FieldsHtml)،
       حلقه‌ی کلون خودکار GSE_TARGETS['topbar-*'] → 'foottop-*' (کاشی‌های «طرح‌های سطر»/«طرح منو»/المان‌ها)،
       حلقه‌ی resend ناحیه‌های همه‌ی نوارها در بلوک iframe load ([['foottop', 'footer_top'], …])؛
     - GSE_STYLE_KEYS کنترلر (foottop_row_*_style / foottop_menu_*_style / foottop_el_*)؛
     - رندر سایت: \App\Support\FooterBars::render('footer_top', 'foottop') در frontend/partials/_footer.blade.php
       قالب (داخل #bsFtrDefault، درست قبل از <footer>؛ جداکننده از ۲۰۲۶-۱۰-۱۶ داخل خودِ <footer> است) — همون کلاس نوار پائین پاورقی هم هست + تأخیر رندرش
       («سرعت و عملکرد ‹ نوارهای بالا و پایین پاورقی»، frontend/partials/_footer_bars_assets.blade.php)؛
       bs_render_bar()/bs_render_topbar_element()/bs_bar_gse_selectors() در app/helpers.php؛ همرنگی با پاورقی (۲۰۲۶-۱۰-۱۷):
       FooterBars::theme() + `:where(.bsc-bar-foottop)` و BSC_FOOTER_THEME در layouts/app.blade.php قالب؛
     - پیش‌نمایش سایت: شاخه‌ی regex مشترک (topbar|main|bottombar|mobilehdr|foottop|footbtm)_(left|center|right)،
       bscEnsureBarZone()/bscBarVisibility()/bscRenderTopbarElement() در layouts/app.blade.php قالب.

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="footer-top">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - نوار بالا</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcFooterTopLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterTopLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcFooterTopCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterTopCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcFooterTopRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterTopRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="foottop-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="foottop-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>
