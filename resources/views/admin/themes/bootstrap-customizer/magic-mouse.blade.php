{{-- ═══ عمومی ‹ ماوس جادویی ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/magic-mouse.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/magic-mouse.js (wireOptionalColorSwatch مشترک در bootstrap-customizer.js)
     ③ ذخیره (PHP):         BootstrapCustomizerController — magicMouseDefaults() / magicMouseRules() / applyMagicMouseSettings() + MAGIC_MOUSE_* / MM1_ELEMENTS
     ④..⑥ سایت:            ندارد — ⚠️ Honest Gap: روی سایت اثر ندارد (پیش‌نمایش زنده هم ندارد)
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php (+ window.pbcInitial*
     همین بخش بالای همان فایل)؛ import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
{{-- ═══ سطح ۳ — عمومی ‹ ماوس جادویی (Capture — «شکل اولیه») ═══
     طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا شده
     (audit کامل + تست end-to-end واقعی هر فیلد + ۲ باگ واقعی رفع شد:
     (۱) رفت‌وبرگشت گرد-شده‌ی HEX→HSV→HEX در موتور مشترک انتخاب‌گر رنگ
     مقدار دقیق تایپ‌شده رو کمی جابه‌جا می‌کرد — در خودِ `color-picker.js`
     رفع شد، نه این‌جا، چون موتور رنگ کاملاً مشترکه؛ (۲) دکمه‌ی «حذف کل
     رنگ» مقدار رو در DB پاک نمی‌کرد (همون کلاس باگِ `isset`/
     `ConvertEmptyStringsToNull` که در «برچسب سفید» هم پیدا شده بود) —
     جزئیات کامل در applyMagicMouseSettings(). این بخش GSE_TARGETS ندارد
     (باکس‌های رنگ از موتور مشترک `colorPicker.open()` استفاده می‌کنن،
     نه از پاپ‌آپ GSE)، پس JS جدا لازم نبود. طبق تصریح کاربر: این فقط
     «شکل اولیه»‌ست — فقط دراپ‌داون (غیرفعال + ۷ نوع)، پیش‌فرض غیرفعال.
     هر «نوع» توضیحات/دسترسی‌های انحصاری خودش رو داره که با انتخاب،
     پنجره‌ی مخصوص خودش باز می‌شه — ولی محتوای اون ۷ پنجره هنوز توسط
     کاربر مشخص نشده، پس فقط انتخاب/ذخیره + یک یادداشت صادقانه
     («این بخش هنوز...») وقتی نوعی غیر از غیرفعال انتخاب بشه. --}}
<div class="pbc-page" data-page="general-magic-mouse">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>ماوس جادویی</span></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>ماوس جادویی</span>
            <select class="pbc-select" id="pbcMagicMouseType">
                <option value="disabled" @selected($settings['magic_mouse_type'] === 'disabled')>~ غیرفعال ~</option>
                @for ($i = 1; $i <= 7; $i++)
                    <option value="type-{{ $i }}" @selected($settings['magic_mouse_type'] === 'type-' . $i)>نوع {{ $i }}</option>
                @endfor
            </select>
        </div>
    </div>

    {{-- برای نوع‌های ۲ تا ۷ که کاربر هنوز اسکرین‌شاتشون رو
         نفرستاده، همون یادداشت صادقانه‌ی قبلی. --}}
    {{-- هر ۷ نوع الان محتوای واقعی دارن، پس این یادداشت
         همیشه مخفیه — عنصر رو حذف نکردم چون اگه در آینده
         نوع جدیدی (فرضاً نوع ۸) بدون محتوا اضافه بشه، همون
         مکانیزم قبلی (در JS) دوباره به‌کارش می‌گیره. --}}
    <p class="pbc-placeholder-note" id="pbcMagicMouseNote" style="display:none">
        تنظیمات اختصاصی این نوع طبق اسکرین‌شات بعدی شما ساخته می‌شه.
    </p>

    {{-- ═══ «ماوس جادویی ‹ نوع ۱» — محتوای واقعی، طبق عکس مرجع ═══ --}}
    <div id="pbcMagicMouseType1Panel" style="{{ $settings['magic_mouse_type'] === 'type-1' ? '' : 'display:none' }}">
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>مخفی کردن نشانگر پیش‌فرض</span>
                <label class="pbc-switch">
                    <input type="checkbox" id="pbcMm1HideDefaultCursor" {{ $settings['mm1_hide_default_cursor'] ? 'checked' : '' }}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
        </div>

        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>رنگ معکوس</span>
                <label class="pbc-switch">
                    <input type="checkbox" id="pbcMm1InverseColor" {{ $settings['mm1_inverse_color'] ? 'checked' : '' }}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
        </div>

        <div class="pbc-field">
            <label class="pb-label" style="display:flex;align-items:center;gap:4px;margin:0 0 4px;color:#6b7686;font-size:11px"><i class="fa-solid fa-circle" style="font-size:5px"></i> آخرین روشن است</label>
            <div class="pbc-check-cols">
                <div>
                    @foreach([
                        'logo' => 'لوگو', 'buttons' => 'دکمه‌ها', 'header-buttons' => 'دکمه‌های سربرگ',
                        'menu-icon' => 'آیکون منو', 'cart-icon' => 'آیکون سبد خرید', 'compare-icon' => 'آیکون مقایسه',
                        'back-to-top-icon' => 'آیکون بازگشت به بالا', 'carousel-arrow' => 'پیکان چرخ فلک',
                    ] as $elKey => $elLabel)
                        <label class="pbc-check-row"><span>{{ $elLabel }}</span><input type="checkbox" class="pbc-checkbox" data-mm1-element="{{ $elKey }}" {{ in_array($elKey, $settings['mm1_elements']) ? 'checked' : '' }}></label>
                    @endforeach
                </div>
                <div>
                    @foreach([
                        'all-links' => 'همه پیوندها', 'social-networks' => 'شبکه‌های اجتماعی', 'menu-items' => 'موارد منو',
                        'search-icon' => 'آیکون جستجو', 'wishlist-icon' => 'آیکون علاقمندی‌ها',
                        'quick-contact' => 'تماس سریع', 'custom-class' => 'کلاس دلخواه',
                    ] as $elKey => $elLabel)
                        <label class="pbc-check-row"><span>{{ $elLabel }}</span><input type="checkbox" class="pbc-checkbox" data-mm1-element="{{ $elKey }}" {{ in_array($elKey, $settings['mm1_elements']) ? 'checked' : '' }}></label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>حلقه داخلی</span>
                <button type="button" class="pbc-color-swatch-optional" id="pbcMm1InnerRingColor"></button>
            </div>
        </div>
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>دایره بیرونی</span>
                <button type="button" class="pbc-color-swatch-optional" id="pbcMm1OuterCircleColor"></button>
            </div>
        </div>
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>در هاور</span>
                <button type="button" class="pbc-color-swatch-optional" id="pbcMm1HoverColor"></button>
            </div>
        </div>

        <div class="pbc-field">
            <div class="pbc-check-cols">
                <div><label class="pbc-check-row"><span>دایره بیرونی</span><input type="checkbox" class="pbc-checkbox" id="pbcMm1OuterCircleEnabled" {{ $settings['mm1_outer_circle_enabled'] ? 'checked' : '' }}></label></div>
                <div><label class="pbc-check-row"><span>حلقه داخلی</span><input type="checkbox" class="pbc-checkbox" id="pbcMm1InnerRingEnabled" {{ $settings['mm1_inner_ring_enabled'] ? 'checked' : '' }}></label></div>
            </div>
            <div class="pbc-check-cols" style="margin-top:4px">
                <div></div>
                <div><label class="pbc-check-row"><span>در هاور</span><input type="checkbox" class="pbc-checkbox" id="pbcMm1HoverEnabled" {{ $settings['mm1_hover_enabled'] ? 'checked' : '' }}></label></div>
            </div>
        </div>
    </div>

    {{-- «ماوس جادویی ‹ نوع‌های ساده» (۲،۳،۴،۵،۶،۷) — طبق عکس‌های
         ۸۷/۸۸/۸۹ کاربر: همه یک سوییچ «مخفی کردن نشانگر
         پیش‌فرض» دارن، ولی تعداد باکس رنگشون فرق می‌کنه
         (نوع۴=۰، نوع۷=۱، بقیه=۲) — یک حلقه‌ی مشترک با تعداد
         رنگ پویا از `MAGIC_MOUSE_SIMPLE_TYPES`، نه ۶ بلوک
         تکراری. --}}
    @foreach (\App\Http\Controllers\Admin\BootstrapCustomizerController::MAGIC_MOUSE_SIMPLE_TYPES as $mmN => $mmColorCount)
        <div id="pbcMagicMouseType{{ $mmN }}Panel" style="{{ $settings['magic_mouse_type'] === 'type-' . $mmN ? '' : 'display:none' }}">
            <div class="pbc-field">
                <div class="pbc-field-label">
                    <span>مخفی کردن نشانگر پیش‌فرض</span>
                    <label class="pbc-switch">
                        <input type="checkbox" id="pbcMm{{ $mmN }}HideDefaultCursor" {{ $settings['mm' . $mmN . '_hide_default_cursor'] ? 'checked' : '' }}>
                        <span class="pbc-switch-track"></span>
                    </label>
                </div>
            </div>
            @for ($mmC = 1; $mmC <= $mmColorCount; $mmC++)
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>رنگ {{ $mmC }}</span>
                        <button type="button" class="pbc-color-swatch-optional" id="pbcMm{{ $mmN }}Color{{ $mmC }}"></button>
                    </div>
                </div>
            @endfor
        </div>
    @endforeach
</div>
