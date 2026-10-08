{{-- ═══ سطح ۳ — سربرگ ‹ ثابت (سمت چسبان) (Capture256) ═══
     عیناً همون الگوی دراپ‌داون لنگرشده‌ی «طرح‌بندی» (`.pbc-layout-menu`/`.pbc-layout-opt`)، این‌بار با ۳ گزینه
     (غیرفعال/چپ/راست) به‌جای ۴.

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-sticky-side.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-sticky-side.js
                            headerStickySideDraft() (spread همون جای قبلی draft)، initHeaderStickySideSection()
                            (دراپ‌داون: باز/بسته، انتخاب گزینه، بستن با کلیک بیرون — همون نقطه‌ی قبلی).
                            بدون GSE_TARGETS و بدون resend (این بخش کاشی GSE و پیش‌نمایش زنده نداره).
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerStickySideDefaults() / headerStickySideRules() /
                            applyHeaderStickySideSettings() (grep: headerStickySide).
     ④ رندر سایت:          ندارد — Honest Gap (RULES.md ۴.۵): `header_sticky_side` فقط انتخاب + ذخیره‌ست و هیچ
                            اثری روی سایت/پیش‌نمایش نداره (تأیید با تست: HTML سایت در هر ۳ وضعیت بایت‌به‌بایت یکسان).
                            برای همین app/Support و partial سایت/پیش‌نمایش نداره.
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialHeaderStickySide بالای bootstrap-customizer.blade.php؛
     - کلاس‌های CSS مشترک دراپ‌داون `.pbc-layout-menu`/`.pbc-layout-grid`/`.pbc-layout-opt` (همون «طرح‌بندی»/«نوار کناری»).

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-sticky-side">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>ثابت - سمت چسبان</span></div>
                @php
                    $bcStickySideOptions = [
                        'disabled' => ['label' => '~ غیرفعال ~', 'icon' => 'mdi mdi-eye-off-outline'],
                        'left' => ['label' => 'چپ', 'icon' => 'mdi mdi-page-layout-sidebar-left'],
                        'right' => ['label' => 'راست', 'icon' => 'mdi mdi-page-layout-sidebar-right'],
                    ];
                    $bcCurrentStickySide = $settings['header_sticky_side'] ?? 'disabled';
                @endphp
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">سمت ثابت</label>
                        <div style="position:relative">
                            <button type="button" id="pbcStickySideBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="{{ $bcStickySideOptions[$bcCurrentStickySide]['icon'] }}" id="pbcStickySideBtnIcon" aria-hidden="true"></i>
                                <span id="pbcStickySideBtnLabel">{{ $bcStickySideOptions[$bcCurrentStickySide]['label'] }}</span>
                            </button>
                            <div id="pbcStickySideMenu" class="pbc-layout-menu">
                                <div class="pbc-layout-grid">
                                    @foreach ($bcStickySideOptions as $bcKey => $bcOpt)
                                        <button type="button" class="pbc-layout-opt {{ $bcCurrentStickySide === $bcKey ? 'active' : '' }}" data-sticky-side="{{ $bcKey }}" data-icon="{{ $bcOpt['icon'] }}" data-label="{{ $bcOpt['label'] }}">
                                            <i class="{{ $bcOpt['icon'] }}" aria-hidden="true"></i><span>{{ $bcOpt['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
