{{-- ═══ سطح ۳ — سربرگ ‹ عنوان و راهنمای مسیر (Capture103) ═══
     دو دراپ‌داون متن‌محور (۶ گزینه، ۳تاـ۳تا) عیناً همون معماری «نوار کناری» (`.pbc-sidebar-grid`)؛ بخش «ذرات» عیناً
     پورت‌شده از همون «ذرات پس‌زمینه»ی تب پیشرفته‌ی کانتینر آرت‌منتور (رنج‌ها/پیش‌فرض‌های یکسان)، این‌بار به‌عنوان یک
     فیلد مستقل سطح-صفحه.

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-title-breadcrumb.js
                            registerHeaderTitleBreadcrumbGseTargets() (۶ کاشی «طرح‌ها»؛ همون نقطه‌ی قبلی)،
                            headerTitleBreadcrumbDraft() (spread همون جای قبلی draft)، initHeaderTitleBreadcrumbSection()
                            (دراپ‌داون‌ها/فیلدها/آیکون‌ها/ذرات — همون نقطه‌ی قبلی)، initHeaderTitleBreadcrumbLivePreview()
                            (پیام‌های title_bar/title_particles با هر click/input/change این صفحه — همون نقطه‌ی قبلی).
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerTitleBreadcrumbDefaults() / headerTitleBreadcrumbRules() /
                            applyHeaderTitleBreadcrumbSettings() (grep: headerTitleBreadcrumb)؛ ثابت‌های TITLE_HEADER_POSITION_OPTIONS /
                            TITLE_TYPE_OPTIONS / TITLE_LOCATION_OPTIONS / TITLE_HOME_TYPE_OPTIONS بالای همون کنترلر
                            (TITLE_PARTICLES_SHAPE_OPTIONS مشترک با «پاورقی ‹ ابزارک‌ها ‹ ذرات»).
     ④ رندر سایت:          app/Support/TitleBreadcrumb.php (کلاس‌های body + مقادیر نوار + نقشه‌ی «مکان»)؛
                            resources/themes/bootstrap-classic/views/frontend/partials/_title_bar.blade.php (markup نوار، با
                            @include در ۷ ویوی وبلاگ/برگه/دسته/برچسب/پروژه — اسم قبلی حفظ شد)،
                            _header_title_breadcrumb_styles.blade.php (CSS نوار + موقعیت سربرگ «پوشش»).
     ⑤ پیش‌نمایش سایت:     resources/themes/bootstrap-classic/views/frontend/partials/_header_title_breadcrumb_preview.blade.php
                            (bscTitleBarPreview / bscTitleParticlesPreview — داخل <script> اصلی لایوت؛ شاخه‌های listener یک‌خطی).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - window.pbcInitialTitle{HeaderPos,Type,ParticlesColor} بالای bootstrap-customizer.blade.php؛
     - bootstrap-customizer.js: wireTextGridDropdown() و wireNumRangePair() (تعریفشون کنار همین بخش موند — بلاگ/پروژه/
       فروشگاه/پاورقی هم ازشون استفاده می‌کنن)، wirePillToggle()، openIconPicker()، wireOptionalColorSwatch() — به‌صورت پارامتر؛
     - GSE_STYLE_KEYS کنترلر (title_breadcrumb_*_style)؛ bs_bar_gse_selectors() در app/helpers.php (سلکتورهای .bs-tb*)؛
     - ذرات سایت: bscLoadParticles() + حلقه‌ی ['bsFwParticles', 'bsTbParticles'] در layouts/app.blade.php (مشترک با پاورقی)؛
     - بخش جدای «عنوان و راهنمای مسیر (جداکننده)»: #bsTbDividerSlot داخل _title_bar و قانون CSS `.bs-tb .bs-fdiv`
       (جایگاه جداکننده داخل نوار، داخل _header_title_breadcrumb_styles) مال اون بخشن.

     یافته‌های audit ۲۰۲۶-۱۰-۰۸ رفع شد:
     ۱. ✅ پیش‌نمایش زنده در بلوک iframe load دوباره ارسال می‌شه (resendHeaderTitleBreadcrumbPreview).
     ۲. ✅ انتخاب آیکون صفحه اصلی/جداکننده منو پیش‌نمایش رو فوراً به‌روز می‌کنه.
     ۳. ✅ دکمه‌ی ✕ حذف هر دو آیکون (#pbcTitleHomeIconClear / #pbcTitleSeparatorIconClear) — برگشت به پیش‌فرض سایت.
     ۴. ✅ آیکون پیش‌فرض «جداکننده منو» در پنل همون آیکون سایت/پیش‌نمایش شد (fa-solid fa-angle-left، قبلاً fa-chevron-left).
     ۵. ✅ «مکان: راهنمای مسیر + عنوان مطالب در بالا» (قبلاً عیناً مثل «پیش‌فرض») واقعی شد (تصمیم کاربر): نوار فقط
        راهنمای مسیر، عنوانِ خودِ صفحه (h1.bs-tb-inline) بالای محتوا می‌مونه — کلاس body bs-tb-keep-title.
     ۶. ✅ RULES.md ۲.۲: متن گزینه‌های دراپ‌داون‌های متن‌محور (`.pbc-sidebar-opt`، مشترک با وبلاگ/پروژه/فروشگاه/طرح‌بندی)
        و دکمه‌ی تریگر همین بخش دیگه نمی‌شکنه — تک‌خط با «…» و متن کامل در title.

     یافته‌های audit دوم ۲۰۲۶-۱۰-۱۶:
     ۷. ✅ «پوشش …»: نوار بالا و سربرگ دیگه روی هم نمی‌افتن، navbar شفاف، چسبان کار می‌کنه — نوار عنوان به اندازه‌ی ارتفاع
        واقعی سربرگ (--bs-hp-h، _header_title_breadcrumb_scripts.blade.php) زیرش بالا کشیده می‌شه.
     ۸. ✅ «سربرگ بعد از عنوان» واقعی شد (تصمیم کاربر): نوار با @push('bsTitleBarTop') بالای سربرگ، بعد از «بنر سربرگ»
        (@stack در components/theme/header.blade.php؛ پیش‌نمایش: جابه‌جایی DOM با #bsTitleBarHome). «سربرگ قبل از عنوان»
        همون چیدمان پیش‌فرضه.
     ۹. ✅ «نوع عنوان: تصویر/کد کوتاه/محتوای برگه دلخواه» واقعی شد (تصمیم کاربر): سه فیلد بالا + TitleBreadcrumb::customHtml()
        (.bs-tb-custom-body جای نوار) + آپلود واقعی تصویر (uploadTitleBreadcrumbImage، ۱۹۲۰px، route …/customizer/title-image).

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-title-breadcrumb">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>عنوان و راهنمای مسیر</span></div>
                @php
                    $bcTitleHeaderPosOptions = [
                        'default' => 'پیش‌فرض',
                        'before-title' => 'سربرگ قبل از عنوان',
                        'after-title' => 'سربرگ بعد از عنوان',
                        'overlay-desktop' => 'پوشش در صفحات دسکتاپ',
                        'overlay-desktop-tablet' => 'پوشش در صفحات دسکتاپ و تبلت',
                        'overlay-all' => 'پوشش در همه صفحات نمایش',
                    ];
                    $bcCurrentTitleHeaderPos = $settings['title_breadcrumb_header_position'] ?? 'default';
                    $bcTitleTypeOptions = [
                        'default' => 'پیش‌فرض',
                        'disabled' => 'غیرفعال',
                        'title-breadcrumb' => 'عنوان و راهنمای مسیر',
                        'custom-image' => 'تصویر دلخواه',
                        'custom-shortcode' => 'کد کوتاه دلخواه',
                        'custom-page-content' => 'محتوای برگه دلخواه',
                    ];
                    $bcCurrentTitleType = $settings['title_breadcrumb_type'] ?? 'default';
                    $bcTitleLocationOptions = [
                        'default' => 'پیش‌فرض',
                        'title-only' => 'فقط عنوان',
                        'title-above-content' => 'عنوان در بالای محتوا',
                        'breadcrumb-and-title' => 'راهنمای مسیر و عنوان',
                        'title-right-breadcrumb-left' => 'عنوان راست و راهنمای مسیر چپ',
                        'breadcrumb-only' => 'راهنمای مسیر',
                        'breadcrumb-left' => 'راهنمای مسیر در سمت چپ',
                        'breadcrumb-title-above-content' => 'راهنمای مسیر و عنوان در بالای مطالب',
                        'breadcrumb-plus-title-above' => 'راهنمای مسیر + عنوان مطالب در بالا',
                    ];
                @endphp

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative;min-width:0">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">موقعیت سربرگ</label>
                        <button type="button" id="pbcTitleHeaderPosBtn" title="{{ $bcTitleHeaderPosOptions[$bcCurrentTitleHeaderPos] }}" style="max-width:100%;display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-browser" aria-hidden="true"></i>
                            <span id="pbcTitleHeaderPosBtnLabel" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0">{{ $bcTitleHeaderPosOptions[$bcCurrentTitleHeaderPos] }}</span>
                        </button>
                        <div id="pbcTitleHeaderPosMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcTitleHeaderPosOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $bcCurrentTitleHeaderPos === $bcKey ? 'active' : '' }}" data-title-header-pos="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative;min-width:0">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوع عنوان</label>
                        <button type="button" id="pbcTitleTypeBtn" title="{{ $bcTitleTypeOptions[$bcCurrentTitleType] }}" style="max-width:100%;display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-heading" aria-hidden="true"></i>
                            <span id="pbcTitleTypeBtnLabel" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0">{{ $bcTitleTypeOptions[$bcCurrentTitleType] }}</span>
                        </button>
                        <div id="pbcTitleTypeMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcTitleTypeOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $bcCurrentTitleType === $bcKey ? 'active' : '' }}" data-title-type="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- «نوع عنوان» دلخواه — فقط فیلد گزینه‌ی انتخابی دیده می‌شه (syncTitleCustomFields در sections/header-title-breadcrumb.js);
                     محتوا جای نوار عنوان روی سایت (App\Support\TitleBreadcrumb::customHtml) — ۲۰۲۶-۱۰-۱۶ --}}
                <script>window.pbcTitleImageUploadUrl = @json(route('admin.themes.bootstrap.customizer.title-image'));</script>
                <div class="pbc-field" id="pbcTitleCustomImageField" style="{{ $bcCurrentTitleType === 'custom-image' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">تصویر</label>
                        <button type="button" class="pbc-btn-small" id="pbcTitleCustomImagePick">بارگذاری</button>
                        <input type="file" id="pbcTitleCustomImageFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcTitleCustomImageUrl" style="flex:1;min-width:0" dir="ltr" placeholder="آدرس تصویر" value="{{ $settings['title_breadcrumb_custom_image'] }}">
                    </div>
                </div>
                <div class="pbc-field" id="pbcTitleCustomShortcodeField" style="{{ $bcCurrentTitleType === 'custom-shortcode' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">کد کوتاه</label>
                        <input type="text" class="pbc-color-hex" id="pbcTitleCustomShortcode" style="flex:1;min-width:0" dir="ltr" placeholder="HTML یا کد کوتاه" value="{{ $settings['title_breadcrumb_custom_shortcode'] }}">
                    </div>
                </div>
                <div class="pbc-field" id="pbcTitleCustomPageField" style="{{ $bcCurrentTitleType === 'custom-page-content' ? '' : 'display:none' }}">
                    <div class="pbc-field-label">
                        <span>برگه</span>
                        <select class="pbc-select" id="pbcTitleCustomPage">{!! $renderPatternOptions($settings['title_breadcrumb_custom_page']) !!}</select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>مکان</span>
                        <select class="pbc-select" id="pbcTitleLocation">
                            @foreach ($bcTitleLocationOptions as $tlVal => $tlLabel)
                                <option value="{{ $tlVal }}" {{ ($settings['title_breadcrumb_location'] ?? 'default') === $tlVal ? 'selected' : '' }}>{{ $tlLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>مخفی کردن راهنمای مسیر</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['title_breadcrumb_hide'] ? 'is-active' : '' }}" id="pbcTitleHideBreadcrumb">{{ $settings['title_breadcrumb_hide'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نوع صفحه اصلی</span>
                        <select class="pbc-select" id="pbcTitleHomeType">
                            <option value="icon" {{ ($settings['title_breadcrumb_home_type'] ?? 'icon') === 'icon' ? 'selected' : '' }}>آیکون</option>
                            <option value="title" {{ ($settings['title_breadcrumb_home_type'] ?? 'icon') === 'title' ? 'selected' : '' }}>عنوان</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون</span>
                        <span style="position:relative;display:inline-flex">
                            <button type="button" class="pbc-social-icon-preview" id="pbcTitleHomeIconPick" data-icon="{{ $settings['title_breadcrumb_home_icon'] }}"><i class="{{ $settings['title_breadcrumb_home_icon'] ?: 'fa-solid fa-house' }}"></i></button>
                            <button type="button" id="pbcTitleHomeIconClear" title="حذف آیکون (برگشت به پیش‌فرض)" style="position:absolute;top:-6px;right:-6px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer;padding:0{{ $settings['title_breadcrumb_home_icon'] ? '' : ';display:none' }}">✕</button>
                        </span>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>جداکننده منو</span>
                        <span style="position:relative;display:inline-flex">
                            <button type="button" class="pbc-social-icon-preview" id="pbcTitleSeparatorIconPick" data-icon="{{ $settings['title_breadcrumb_separator_icon'] }}"><i class="{{ $settings['title_breadcrumb_separator_icon'] ?: 'fa-solid fa-angle-left' }}"></i></button>
                            <button type="button" id="pbcTitleSeparatorIconClear" title="حذف آیکون (برگشت به پیش‌فرض)" style="position:absolute;top:-6px;right:-6px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer;padding:0{{ $settings['title_breadcrumb_separator_icon'] ? '' : ';display:none' }}">✕</button>
                        </span>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>طرح‌ها</span> <i class="fa-solid fa-swatchbook"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-inner-row"><i class="fa-solid fa-grip-lines"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-container-br"><i class="fa-regular fa-square"></i><span>کانتینر BR</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-inner-row-br"><i class="fa-solid fa-grip-lines"></i><span>ردیف داخلی BR</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-path"><i class="fa-solid fa-signs-post"></i><span>راهنمای مسیر</span></div>
                </div>

                <div class="pbc-section-bar"><span>ذرات</span> <i class="fa-solid fa-snowflake"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ذرات؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['title_breadcrumb_particles_enabled'] ? 'is-active' : '' }}" id="pbcTitleParticlesEnabled">{{ $settings['title_breadcrumb_particles_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div id="pbcTitleParticlesBody" style="{{ $settings['title_breadcrumb_particles_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ذرات</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcTitleParticlesColorSwatch"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>شکل ذرات</span>
                            <select class="pbc-select" id="pbcTitleParticlesShape">
                                @foreach (['circle'=>'دایره','square'=>'مربع','triangle'=>'مثلث','star'=>'ستاره','polygon'=>'چندضلعی','line'=>'خط'] as $shVal => $shLabel)
                                    <option value="{{ $shVal }}" {{ ($settings['title_breadcrumb_particles_shape'] ?? 'circle') === $shVal ? 'selected' : '' }}>{{ $shLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>اندازه ذرات (px)</span>
                            <div style="display:flex;gap:6px;flex:0 0 140px">
                                <input type="number" class="pbc-color-hex" min="1" max="50" step="1" placeholder="حداقل" id="pbcTitleParticlesSizeMin" value="{{ $settings['title_breadcrumb_particles_size_min'] ?? 2 }}">
                                <input type="number" class="pbc-color-hex" min="1" max="50" step="1" placeholder="حداکثر" id="pbcTitleParticlesSizeMax" value="{{ $settings['title_breadcrumb_particles_size_max'] ?? 5 }}">
                            </div>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تراکم</label>
                            <input type="number" class="pb-input" style="width:64px" min="20" max="200" step="1" id="pbcTitleParticlesDensityNum" value="{{ $settings['title_breadcrumb_particles_density'] ?? 80 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="20" max="200" step="1" id="pbcTitleParticlesDensityRange" value="{{ $settings['title_breadcrumb_particles_density'] ?? 80 }}">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">سرعت</label>
                            <input type="number" class="pb-input" style="width:64px" min="0.5" max="5" step="0.5" id="pbcTitleParticlesSpeedNum" value="{{ $settings['title_breadcrumb_particles_speed'] ?? 1 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="0.5" max="5" step="0.5" id="pbcTitleParticlesSpeedRange" value="{{ $settings['title_breadcrumb_particles_speed'] ?? 1 }}">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">شفافیت</label>
                            <input type="number" class="pb-input" style="width:64px" min="0.1" max="1" step="0.05" id="pbcTitleParticlesOpacityNum" value="{{ $settings['title_breadcrumb_particles_opacity'] ?? 1 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="0.1" max="1" step="0.05" id="pbcTitleParticlesOpacityRange" value="{{ $settings['title_breadcrumb_particles_opacity'] ?? 1 }}">
                    </div>
                </div>
            </div>
