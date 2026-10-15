{{-- ═══ عمومی ‹ بارگذاری صفحه ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/page-loading.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/page-loading.js (wireImageUploadField مشترک در bootstrap-customizer.js)
     ③ ذخیره (PHP):         BootstrapCustomizerController — pageLoadingDefaults() / pageLoadingRules() / applyPageLoadingSettings()
     ④ منطق سایت:          app/Support/PageLoading.php
     ⑤ markup/CSS سایت:     frontend/partials/_page_loading.blade.php (شرط @if در layout) + _page_loading_styles.blade.php
     ⑥ پیش‌نمایش زنده‌ی سایت: frontend/partials/_page_loading_preview.blade.php
     ⑦ تست:                 tests/Feature/CustomizerGeneralSectionTest.php
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php (+ window.pbcInitial*
     همین بخش بالای همان فایل)؛ import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
{{-- ═══ سطح ۳ — عمومی ‹ بارگذاری صفحه (Capture #196/#197) ═══
     طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا شده
     (audit کامل + تست end-to-end واقعی، بدون باگ کد — فقط یک Honest Gap
     (RULES.md ۴.۵) برای نوع «کل دلخواه» مستند شد — ۲۰۲۶-۱۰-۰۶).
     حالت پیش‌فرض: فقط سوییچ (خاموش) — Capture #196. با فعال
     شدن سوییچ، افکت/نوع/تصویر + بخش «طرح» (دو کاشی: بارگذاری
     صفحه/پس‌زمینه، هر دو همون پاپ‌آپ عمومی GSE رو بدون تب
     هاور می‌گیرن، طبق تأیید صریح کاربر) نمایان می‌شن —
     Capture #197. فیلد «تصویر» فقط وقتی «نوع» روی «تصویر»ه
     نشون داده می‌شه. --}}
<div class="pbc-page" data-page="general-page-loading">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>بارگذاری صفحه</span></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>بارگذاری صفحه</span>
            <label class="pbc-switch">
                <input type="checkbox" id="pbcPageLoadingEnabled" {{ $settings['page_loading_enabled'] ? 'checked' : '' }}>
                <span class="pbc-switch-track"></span>
            </label>
        </div>
    </div>

    <div id="pbcPageLoadingFields" style="{{ $settings['page_loading_enabled'] ? '' : 'display:none' }}">
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>افکت</span>
                <select class="pbc-select" id="pbcPageLoadingEffect">
                    @foreach([
                        'fade' => 'محو شدن', 'bottom' => 'پائین', 'top' => 'بالا',
                        'left' => 'چپ', 'right' => 'راست', 'circle' => 'دایره',
                        'center-h' => 'وسط افقی', 'center-v' => 'وسط عمودی',
                        'polygon-1' => 'چند ضلعی ۱', 'polygon-2' => 'چند ضلعی ۲',
                        'polygon-3' => 'چند ضلعی ۳', 'polygon-4' => 'چند ضلعی ۴',
                        'polygon-5' => 'چند ضلعی ۵',
                    ] as $effectVal => $effectLabel)
                        <option value="{{ $effectVal }}" @selected($settings['page_loading_effect'] === $effectVal)>{{ $effectLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>نوع</span>
                <select class="pbc-select" id="pbcPageLoadingType">
                    @foreach(['image' => 'تصویر', 'percentage' => 'درصد', 'custom' => 'کل دلخواه'] as $typeVal => $typeLabel)
                        <option value="{{ $typeVal }}" @selected($settings['page_loading_type'] === $typeVal)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- این صفحه‌ی مستقل media picker واقعی آرت‌منتور رو نداره
             (همون محدودیت مستندشده‌ی فیلد «تصویر پس‌زمینه»‌ی
             پاپ‌آپ GSE) — به‌جاش «بارگذاری» یک `<input type=file>`
             واقعی رو باز می‌کنه و فایل انتخابی رو با FileReader
             به data-URI تبدیل می‌کنه (بدون نیاز به endpoint سرور
             جدید) — برای گرافیک‌های کوچیک بارگذاری (اسپینر/آیکون)
             کاملاً واقعی و کاربردیه، نه صرفاً نمایشی. --}}
        <div class="pbc-field" id="pbcPageLoadingImageField" style="{{ $settings['page_loading_type'] === 'image' ? '' : 'display:none' }}">
            <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">تصویر</label>
            <div style="display:flex;align-items:center;gap:8px">
                <button type="button" class="pbc-btn-small" id="pbcPageLoadingImagePick">بارگذاری</button>
                <input type="file" id="pbcPageLoadingImageFile" accept="image/*" style="display:none">
                <input type="text" class="pbc-color-hex" id="pbcPageLoadingImageUrl" style="flex:1" placeholder="آدرس تصویر" value="{{ $settings['page_loading_image'] }}">
            </div>
        </div>

        <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-palette"></i></div>
        <div class="pbc-grid">
            <div class="pbc-tile" id="pbcOpenPageLoadingLoaderStyle"><i class="fa-solid fa-spinner"></i><span>بارگذاری صفحه</span></div>
            <div class="pbc-tile" id="pbcOpenPageLoadingBgStyle"><i class="fa-regular fa-square"></i><span>پس‌زمینه</span></div>
        </div>
    </div>
</div>
