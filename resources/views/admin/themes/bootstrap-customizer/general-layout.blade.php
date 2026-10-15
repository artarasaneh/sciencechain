{{-- ═══ عمومی ‹ طرح‌بندی ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/general-layout.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/general-layout.js (wireWidthPair مشترک در bootstrap-customizer.js)
     ③ ذخیره (PHP):         BootstrapCustomizerController — generalLayoutDefaults() / generalLayoutRules() / applyGeneralLayoutSettings()
     ④ منطق سایت:          app/Support/GeneralLayout.php (کلاس‌های body، --bsc-site-width، viewport در layouts/app.blade.php)
     ⑤ CSS سایت:           frontend/partials/_general_layout_styles.blade.php + _general_layout_width_styles.blade.php
     ⑥ پیش‌نمایش زنده‌ی سایت: frontend/partials/_general_layout_preview.blade.php (شاخه‌های layout_extras/layout_mode)
     ⑦ تست:                 tests/Feature/CustomizerGeneralSectionTest.php
        کاشی «جعبه‌ای» صفحه‌ی «رنگ‌ها و طرح‌ها» هم همین layout_mode را می‌نویسد (sections/general-colors.js).
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php (+ window.pbcInitial*
     همین بخش بالای همان فایل)؛ import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
            {{-- ═══ سطح ۳ — عمومی ‹ طرح‌بندی ═══
                 طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا
                 شده (audit کامل + تست end-to-end واقعی — ۲۰۲۶-۱۰-۰۴). تأیید
                 شد «طرح‌بندی»/«عرض سایت»/«غیرفعال‌سازی واکنشگرا»/«نوار کناری
                 چسبان» واقعاً روی HTML/CSS سایت اعمال می‌شن؛ «نوار کناری»/
                 «عرض موبایل»/«عرض تبلت» هنوز فقط UI+ذخیره‌ان (جزئیات کامل در
                 generalLayoutDefaults() کنترلر). --}}
            <div class="pbc-page" data-page="general-layout">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>طرح‌بندی</span></div>
                @php
                    $bcLayoutOptions = [
                        'grid' => 'شبکه',
                        'full-width' => 'تمام عرض',
                        'boxed' => 'جعبه‌ای',
                        'boxed-bordered' => 'جعبه‌ای با حاشیه',
                    ];
                    $bcCurrentLayout = $settings['layout_mode'] ?? 'full-width';
                @endphp
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">طرح‌بندی</label>
                        <button type="button" id="pbcLayoutBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-device-imac" aria-hidden="true"></i>
                            <span id="pbcLayoutBtnLabel">{{ $bcLayoutOptions[$bcCurrentLayout] }}</span>
                        </button>
                        <div id="pbcLayoutMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-layout-grid">
                                @foreach ($bcLayoutOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-layout-opt {{ $bcCurrentLayout === $bcKey ? 'active' : '' }}" data-layout="{{ $bcKey }}" data-label="{{ $bcLabel }}">
                                        <i class="ti ti-device-imac" aria-hidden="true"></i><span>{{ $bcLabel }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ═══ خط دوم — نوار کناری (Capture #83) ═══
                     فقط انتخاب‌گر + ذخیره؛ اعمال واقعی روی HTML سایت
                     (کشیدن واقعی نوار کناری از ماژول ابزارک‌ها) هنوز پیاده
                     نشده. برخلاف «طرح‌بندی» بالا (۴ گزینه، یک ردیف،
                     آیکون+متن‌زیرش)، این‌جا طبق توضیح صریح کاربر ۶ گزینه‌ی
                     متن‌خالص، ۳تاـ۳تا در دو ردیف (نه یک ردیف ۶تایی) —
                     تصمیم آگاهانه‌ی خودِ کاربر، نه نقض قانون تک‌خطی (که
                     مخصوص هم‌خط‌بودنِ لیبل+کنترلِ خودِ فیلده، نه شکل داخلی
                     گرید گزینه‌ها). --}}
                @php
                    $bcSidebarOptions = [
                        'none' => 'بدون نوار کناری',
                        'full-width' => 'عرض کامل',
                        'centered' => 'حالت وسط‌چین',
                        'right' => 'نوار کناری راست',
                        'left' => 'نوار کناری چپ',
                        'both' => 'نوار کناری دو طرف',
                    ];
                    $bcCurrentSidebar = $settings['sidebar_layout'] ?? 'none';
                @endphp
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوار کناری</label>
                        <button type="button" id="pbcSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                            <span id="pbcSidebarBtnLabel">{{ $bcSidebarOptions[$bcCurrentSidebar] }}</span>
                        </button>
                        <div id="pbcSidebarMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcSidebarOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $bcCurrentSidebar === $bcKey ? 'active' : '' }}" data-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- خط سوم — عرض سایت/موبایل/تبلت + دو سوییچ (Capture #83
                     ادامه). «عرض سایت» واقعاً روی CSS سایت اعمال می‌شه
                     (`--bsc-site-width`)؛ «عرض موبایل»/«عرض تبلت» فقط
                     ذخیره می‌شن، هیچ breakpoint واقعی CSS سایت بهشون وصل
                     نیست. --}}
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">عرض سایت</label>
                        <input type="number" class="pb-input" id="pbcSiteWidthNum" style="width:70px;flex:none" min="0">
                    </div>
                    <input type="range" class="pb-slider" id="pbcSiteWidthRange" min="960" max="1920" step="10" style="width:100%;margin-top:8px">
                </div>

                <div class="pbc-field" style="display:flex;gap:14px">
                    <div style="flex:1;min-width:0">
                        <label class="pb-label" style="margin:0 0 6px;font-size:13px;color:#dfe4ea">عرض موبایل</label>
                        <input type="number" class="pb-input" id="pbcMobileWidthNum" style="width:100%" min="0">
                        <input type="range" class="pb-slider" id="pbcMobileWidthRange" min="320" max="768" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div style="flex:1;min-width:0">
                        <label class="pb-label" style="margin:0 0 6px;font-size:13px;color:#dfe4ea">عرض تبلت</label>
                        <input type="number" class="pb-input" id="pbcTabletWidthNum" style="width:100%" min="0">
                        <input type="range" class="pb-slider" id="pbcTabletWidthRange" min="768" max="1200" step="1" style="width:100%;margin-top:8px">
                    </div>
                </div>

                <div class="pbc-field" style="display:flex;align-items:center;justify-content:space-between">
                    <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">غیرفعال‌سازی واکنشگرا</label>
                    <div class="pb-btn-group" id="pbcDisableResponsiveGroup" style="width:auto">
                        <button type="button" data-val="1">فعال</button>
                        <button type="button" class="active" data-val="0">غیرفعال</button>
                    </div>
                </div>

                <div class="pbc-field" style="display:flex;align-items:center;justify-content:space-between">
                    <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوار کناری چسبان</label>
                    <div class="pb-btn-group" id="pbcStickySidebarGroup" style="width:auto">
                        <button type="button" data-val="1">فعال</button>
                        <button type="button" class="active" data-val="0">غیرفعال</button>
                    </div>
                </div>
            </div>
