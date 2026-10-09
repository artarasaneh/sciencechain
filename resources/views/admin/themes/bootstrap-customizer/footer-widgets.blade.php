{{-- ═══ سطح ۳ — پاورقی ‹ ابزارک‌ها (Capture264/105) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/footer-widgets.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/footer-widgets.js
                            (کاشی‌های GSE + کلیدهای draft + رفتار پنل + پیش‌نمایش زنده‌ی ذرات/ستون‌ها)
     ③ ذخیره (PHP):         BootstrapCustomizerController — footerWidgetsDefaults() / footerWidgetsRules() /
                            applyFooterWidgetsSettings() + ثابت FOOTER_WIDGETS_COLUMNS_OPTIONS (منحصر؛
                            TITLE_PARTICLES_SHAPE_OPTIONS مشترک با «عنوان و راهنمای مسیر») — طبق RULES.md
                            ۴.۸ داخل همون کنترلر (grep: footerWidgets)
     ④ منطق محاسبه‌ای سایت: app/Support/FooterWidgetsLayout.php (particlesEnabled/particlesConfig/columnsCssRule
                            — ⚠️ با App\Support\FooterWidgets اشتباه نگیر، آن فیچر جدای تأخیر رندر است)
     ⑤ رندر ابزارک‌ها:      resources/themes/bootstrap-classic/views/frontend/partials/_footer_widgets.blade.php
     ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_footer_widgets_preview.blade.php
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ @include ⑤ در frontend/partials/_footer.blade.php؛ @include ⑥
     و شاخه‌های footer_particles/footer_columns در listener پیام‌های کاستومایزر + کلیدهای
     footer_widgets_*_style در نقشه‌ی سلکتورهای GSE ($bsGseSelectors/BSC_GSE_SELECTORS) در layouts/app.blade.php
     قالب؛ window.pbcInitialFooterWidgetsParticlesColor در اسکریپت اصلی bootstrap-customizer.blade.php.

     «ستون‌ها»: ۲۰ الگوی چیدمان کسری (از عکس ۱۰۵) + پیش‌فرض
     «~ انتخاب ~»؛ ۷ کاشی GSE (فقط «لینک» با هاور)؛ «ذرات»
     عیناً پورت‌شده از همون بخش «عنوان و راهنمای مسیر». --}}
            @php
                $bcFooterWidgetsColumnsOptions = [
                    '' => '~ انتخاب ~',
                    'full' => '۱/۱',
                    'half-half' => '۱/۲ ۱/۲',
                    'two-third-third' => '۲/۳ ۱/۳',
                    'third-two-third' => '۱/۳ ۲/۳',
                    'three-quarter-quarter' => '۳/۴ ۱/۴',
                    'quarter-three-quarter' => '۱/۴ ۳/۴',
                    'third-third-third' => '۱/۳ ۱/۳ ۱/۳',
                    'quarter-half-quarter' => '۱/۴ ۲/۴ ۱/۴',
                    'half-quarter-quarter' => '۲/۴ ۱/۴ ۱/۴',
                    'quarter-quarter-half' => '۱/۴ ۱/۴ ۲/۴',
                    'four6-one6-one6' => '۴/۶ ۱/۶ ۱/۶',
                    'one6-four6-one6' => '۱/۶ ۴/۶ ۱/۶',
                    'one6-one6-four6' => '۱/۶ ۱/۶ ۴/۶',
                    'quarter-x4' => '۱/۴ ۱/۴ ۱/۴ ۱/۴',
                    'fifth-x5' => '۱/۵ ۱/۵ ۱/۵ ۱/۵ ۱/۵',
                    'one6-one6-one6-three6' => '۱/۶ ۱/۶ ۱/۶ ۳/۶',
                    'three6-one6-one6-one6' => '۳/۶ ۱/۶ ۱/۶ ۱/۶',
                    'two6-one6-one6-one6-one6' => '۲/۶ ۱/۶ ۱/۶ ۱/۶ ۱/۶',
                    'one6-one6-one6-one6-two6' => '۱/۶ ۱/۶ ۱/۶ ۱/۶ ۲/۶',
                    'sixth-x6' => '۱/۶ ۱/۶ ۱/۶ ۱/۶ ۱/۶ ۱/۶',
                ];
            @endphp
<div class="pbc-page" data-page="footer-widgets">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - ابزارک‌ها</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ستون‌ها</span>
                        <select class="pbc-select" id="pbcFooterWidgetsColumns">
                            @foreach ($bcFooterWidgetsColumnsOptions as $fwVal => $fwLabel)
                                <option value="{{ $fwVal }}" {{ $settings['footer_widgets_columns'] === $fwVal ? 'selected' : '' }}>{{ $fwLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="footer-widgets-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-inner-row"><i class="fa-solid fa-grip-lines"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-widgets"><i class="fa-solid fa-table-cells"></i><span>ابزارک‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-titles"><i class="fa-solid fa-heading"></i><span>عنوان‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-heading-shape-1"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۱</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-heading-shape-2"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۲</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-links"><i class="fa-solid fa-link"></i><span>لینک‌ها</span></div>
                </div>

                <div class="pbc-section-bar"><span>ذرات</span> <i class="fa-solid fa-snowflake"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ذرات؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['footer_widgets_particles_enabled'] ? 'is-active' : '' }}" id="pbcFooterWidgetsParticlesEnabled">{{ $settings['footer_widgets_particles_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div id="pbcFooterWidgetsParticlesBody" style="{{ $settings['footer_widgets_particles_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ذرات</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcFooterWidgetsParticlesColorSwatch"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>شکل ذرات</span>
                            <select class="pbc-select" id="pbcFooterWidgetsParticlesShape">
                                @foreach (['circle'=>'دایره','square'=>'مربع','triangle'=>'مثلث','star'=>'ستاره','polygon'=>'چندضلعی','line'=>'خط'] as $shVal => $shLabel)
                                    <option value="{{ $shVal }}" {{ ($settings['footer_widgets_particles_shape'] ?? 'circle') === $shVal ? 'selected' : '' }}>{{ $shLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>اندازه ذرات (px)</span>
                            <div style="display:flex;gap:6px;flex:0 0 140px">
                                <input type="number" class="pbc-color-hex" min="1" max="50" step="1" placeholder="حداقل" id="pbcFooterWidgetsParticlesSizeMin" value="{{ $settings['footer_widgets_particles_size_min'] ?? 2 }}">
                                <input type="number" class="pbc-color-hex" min="1" max="50" step="1" placeholder="حداکثر" id="pbcFooterWidgetsParticlesSizeMax" value="{{ $settings['footer_widgets_particles_size_max'] ?? 5 }}">
                            </div>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تراکم</label>
                            <input type="number" class="pb-input" style="width:64px" min="20" max="200" step="1" id="pbcFooterWidgetsParticlesDensityNum" value="{{ $settings['footer_widgets_particles_density'] ?? 80 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="20" max="200" step="1" id="pbcFooterWidgetsParticlesDensityRange" value="{{ $settings['footer_widgets_particles_density'] ?? 80 }}">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">سرعت</label>
                            <input type="number" class="pb-input" style="width:64px" min="0.5" max="5" step="0.5" id="pbcFooterWidgetsParticlesSpeedNum" value="{{ $settings['footer_widgets_particles_speed'] ?? 1 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="0.5" max="5" step="0.5" id="pbcFooterWidgetsParticlesSpeedRange" value="{{ $settings['footer_widgets_particles_speed'] ?? 1 }}">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">شفافیت</label>
                            <input type="number" class="pb-input" style="width:64px" min="0.1" max="1" step="0.05" id="pbcFooterWidgetsParticlesOpacityNum" value="{{ $settings['footer_widgets_particles_opacity'] ?? 1 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="0.1" max="1" step="0.05" id="pbcFooterWidgetsParticlesOpacityRange" value="{{ $settings['footer_widgets_particles_opacity'] ?? 1 }}">
                    </div>
                </div>
            </div>
