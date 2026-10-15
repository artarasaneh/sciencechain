{{-- ═══ عمومی ‹ رنگ‌ها و طرح‌ها ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/general-colors.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/general-colors.js (GSE_TARGETS ۱۱ کاشی + draft + رنگ‌ها + کاشی «جعبه‌ای»)
     ③ ذخیره (PHP):         BootstrapCustomizerController — generalColorsDefaults() / generalColorsRules() / applyGeneralColorsSettings() (کاشی‌های GSE: GSE_STYLE_KEYS مشترک)
     ④ منطق سایت:          app/Support/GeneralColors.php (--bs-primary/--bs-secondary، data-bs-theme)
     ⑤ CSS سایت:           بلوک :root مشترک layouts/app.blade.php + موتور مشترک GSE ($bsGseSelectors / bs_global_style_css) — دست نزن
     ⑥ پیش‌نمایش زنده‌ی سایت: frontend/partials/_general_colors_preview.blade.php
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php (+ window.pbcInitial*
     همین بخش بالای همان فایل)؛ import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
            {{-- ═══ سطح ۳ — عمومی ‹ رنگ‌ها و طرح‌ها ═══
                 طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا
                 شده (audit کامل + تست end-to-end واقعی — ۲۰۲۶-۱۰-۰۴). تأیید
                 شد «رنگ پایه»/«رنگ دوم»/«حالت تیره» + هر ۱۱ کاشی پاپ‌آپ
                 GSE («استایل کلی سایت» ۵ کاشی + «نوار کناری و ابزارک‌ها»
                 ۶ کاشی) واقعاً روی iframe پیش‌نمایش و سایت منتشرشده اعمال
                 می‌شن؛ یک باگ واقعی پیدا و رفع شد («نوار کناری» selector
                 سمت PHP/JS تهی بود — جزئیات در GSE_TARGETS['sidebar']،
                 bootstrap-customizer.js). «ابزارک‌ها»/«شکل عنوان ۱»/«شکل
                 عنوان ۲» هنوز فقط UI+ذخیره‌ان (جزئیات در CHANGELOG-ARCHIVE.md). --}}
            <div class="pbc-page" data-page="general-colors">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>رنگ‌ها و طرح‌ها</span></div>

                {{-- رنگ پایه — یک‌خطی (لیبل راست، سواچ+هگزا چپ)، عیناً همون
                     الگوی موجودِ خودِ این پنل (`.pbc-field-label`، مثل
                     «حالت تیره» زیرش) — نه یک ردیف مشترک با «رنگ دوم».
                     باکس هگزا با یک عرض ثابت کوچک (نه `flex:1`) تا فضای
                     خالیِ قبلی حذف بشه، بدون اینکه عرض کلِ پنل (قفل‌شده
                     روی ۳۰۰px، برابر عرض آرت‌منتور) اصلاً دست بخوره. --}}
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>رنگ پایه</span>
                        <div style="display:flex;align-items:center;gap:6px">
                            <button type="button" class="pbc-color-swatch" id="pbcPrimaryPicker" title="انتخاب رنگ پایه"></button>
                            <input type="text" class="pbc-color-hex" id="pbcPrimaryHex" value="{{ $settings['primary_color'] }}" maxlength="7" style="flex:none;width:76px">
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>رنگ دوم</span>
                        <div style="display:flex;align-items:center;gap:6px">
                            <button type="button" class="pbc-color-swatch" id="pbcSecondaryPicker" title="انتخاب رنگ دوم"></button>
                            <input type="text" class="pbc-color-hex" id="pbcSecondaryHex" value="{{ $settings['secondary_color'] }}" maxlength="7" style="flex:none;width:76px">
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>حالت تیره</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcDarkMode" {{ $settings['dark_mode'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                    <div class="pbc-field-hint">فعال‌شدن، کل سایت را برای همه‌ی بازدیدکننده‌ها تیره می‌کند (نه فقط خودتان).</div>
                </div>

                <div class="pbc-section-bar"><span>استایل کلی سایت</span> <i class="fa-solid fa-palette"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" id="pbcOpenWholeSiteStyle"><i class="ti ti-app-window"></i><span>کل سایت</span></div>
                    <div class="pbc-tile {{ ($settings['layout_mode'] ?? 'full-width') === 'boxed' ? 'active' : '' }}" id="pbcSetBoxedLayout" title="فعال‌سازی حالت جعبه‌ای (همون گزینه‌ی «جعبه‌ای» در طرح‌بندی)"><i class="fa-regular fa-square"></i><span>جعبه‌ای</span></div>
                    <div class="pbc-tile" id="pbcOpenButtonsStyle"><i class="fa-regular fa-square-minus"></i><span>دکمه‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenImagesStyle"><i class="fa-regular fa-image"></i><span>تصاویر</span></div>
                    <div class="pbc-tile" id="pbcOpenHintTextStyle"><i class="fa-regular fa-square-check"></i><span>متن راهنماها</span></div>
                    <div class="pbc-tile" id="pbcOpenInputTextStyle"><i class="fa-solid fa-keyboard"></i><span>متن ورودی</span></div>
                </div>

                <div class="pbc-section-bar"><span>نوار کناری و ابزارک‌ها</span> <i class="fa-solid fa-palette"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" id="pbcOpenSidebarStyle"><i class="fa-solid fa-table-columns"></i><span>نوارکناری</span></div>
                    <div class="pbc-tile" id="pbcOpenWidgetsStyle"><i class="fa-solid fa-table-cells-large"></i><span>ابزارک‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenHeadingsStyle"><i class="fa-solid fa-heading"></i><span>عنوان‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenLinksStyle"><i class="fa-solid fa-link"></i><span>لینک‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenHeadingShape1Style"><i class="fa-regular fa-square-check"></i><span>شکل عنوان ۱</span></div>
                    <div class="pbc-tile" id="pbcOpenHeadingShape2Style"><i class="fa-regular fa-square-check"></i><span>شکل عنوان ۲</span></div>
                </div>

                <div class="pbc-section-bar"><span>طرح کیت دلخواه</span> <i class="fa-solid fa-palette"></i></div>
                <div class="pbc-kit-box">
                    <div class="pbc-field-label">
                        <span>افزودن طرح کیت دلخواه</span>
                    </div>
                    <p class="pbc-field-hint">بعد از افزودن، تنظیمات را ذخیره کنید و صفحه را بارگذاری مجدد کنید.</p>
                    <button type="button" class="pbc-btn-add" data-goto="placeholder" data-placeholder-title="طرح کیت دلخواه">
                        <i class="fa-solid fa-plus"></i> افزودن
                    </button>
                </div>
            </div>
