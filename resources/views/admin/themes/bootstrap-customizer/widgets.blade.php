{{-- ═══ سطح ۲/۳ — ابزارک‌ها (لیست zoneها + ویرایشگر یک zone + پاپ‌آپ کاتالوگ) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/widgets.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/widgets.js
                            (کاتالوگ + widgetsPanel + تمام رندرر/وایرینگ فیلدهای هر نوع)
     ③ ذخیره (PHP):         WidgetController / WidgetZoneController / WidgetAssignmentController
                            (مستقل از BootstrapCustomizerController — سیستم واقعیِ Widget/WidgetZone
                            است، نه یک Setting کاستومایزر؛ دقیقاً همون تصمیم معماری «فهرست‌ها»)
     ④ رندر سایت:           resources/views/widgets/{zone,list,types/*}.blade.php
                            (از app/Services/WidgetManager.php صدا زده می‌شه)
     نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن initWidgetsSection در bootstrap-customizer.js (بلافاصله بعد از initMenusSection)؛
     WIDGET_GSE_SUBTARGETS/widgetsGseTargetKey/widgetsGseParseTarget/gseWidgetInstances که در
     bootstrap-customizer.js می‌مونن چون داخل موتور مشترک GSE instance‌محور تنیده شدن (نه مخصوص
     همین بخش، طبق قانون ۴.۱۰.۶).

     روی همون سیستم واقعیِ Widget/WidgetZone کار می‌کنه (نه یک Setting تزئینی)،
     دقیقاً همون تصمیم معماری «فهرست‌ها». 🐛 رفع‌شده (کامنت کهنه، چک نهایی
     ۲۰۲۶-۱۰-۱۹): این‌جا قبلاً می‌گفت «فعلاً فقط zoneهای فوتر نمایش داده
     می‌شن، sidebar هنوز اضافه نشده» — نادرست بود؛ تأیید زنده با `panelZones()`:
     پنل همین الان هم zoneهای فوتر (`footer-col-%`) هم `sidebar` هم
     `offcanvas` رو نشون می‌ده. فقط `header`/`footer-social` (که در DB
     واقعاً وجود دارن) عمداً از فیلتر `panelZones()` بیرون‌اند. --}}
            <div class="pbc-page" data-page="widgets">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>ابزارک‌ها</span></div>
                <div class="pbc-section-bar"><span>ابزارک‌ها</span> <i class="fa-solid fa-shapes"></i></div>
                <div id="pbcWidgetsZoneList"></div>
            </div>

            {{-- ═══ سطح ۳ — ابزارک‌ها ‹ یک zone خاص (پاورقی ۱/۲/۳) ═══ --}}
            <div class="pbc-page" data-page="widgets-zone">
                <div class="pbc-crumb" data-goto="widgets"><i class="ti ti-arrow-big-right-lines"></i><span id="pbcWidgetsZoneCrumb">ابزارک‌ها - ...</span></div>

                <p class="pbc-info-note" id="pbcWidgetsZoneIntro">افزودن ابزارک در این قسمت برای نمایش در ... است.</p>

                <ul id="pbcWidgetsZoneList2" style="list-style:none;margin:0;padding:0 16px 10px;display:flex;flex-direction:column;gap:6px"></ul>

                <div class="pbc-field">
                    <button type="button" class="pbc-btn-small" id="pbcWidgetsAddBtn" style="width:100%;text-align:center">+ اضافه کردن ابزارک</button>
                </div>
            </div>

            {{-- ═══ پاپ‌آپ «افزودن ابزارک» — کاتالوگ کامل انواع ابزارک ═══
                 طبق تصریح کاربر: فقط ۸ آیتم (از ۵۲ تا) روی نوع واقعیِ
                 دارای رندر واقعی (menu/social/html/text/recent_posts)
                 نشسته‌ن؛ بقیه فقط UI/ظاهری‌ان (کلیک روشون صادقانه می‌گه
                 «هنوز پیاده‌سازی نشده»، نه این‌که چیزی جعل کنه) — طبق
                 پاسخ صریح کاربر («حتی ظاهر رو هم بسازی مشکلی نیست»). --}}
            <div class="pbc-menu-picker-overlay" id="pbcWidgetPickerOverlay">
                <div class="pbc-menu-picker-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                        <strong style="font-size:13px;color:#dfe4ea">افزودن ابزارک</strong>
                        <button type="button" id="pbcWidgetPickerClose" style="background:none;border:none;color:#9aa4b2;cursor:pointer;font-size:16px">✕</button>
                    </div>
                    <input type="text" class="pb-input" id="pbcWidgetPickerSearch" placeholder="جستجوی ابزارک‌ها..." style="width:100%;margin-bottom:8px">
                    <div id="pbcWidgetPickerList" style="max-height:60vh;overflow-y:auto"></div>
                    <p class="pbc-info-note" id="pbcWidgetPickerEmpty" style="display:none">هیچ ابزارکی با این عبارت پیدا نشد.</p>
                </div>
            </div>
