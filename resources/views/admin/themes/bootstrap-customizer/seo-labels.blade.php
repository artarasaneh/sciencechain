{{-- ═══ سطح ۳ — عمومی ‹ برچسب‌های سئو و عنوان ═══
     طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا شده
     (audit کامل + تست end-to-end واقعی هر ۶ فیلد + ۱ باگ واقعی رفع شد:
     خالی‌کردن «توضیحات کوتاه»/«کلید واژه‌ها» و ذخیره، مقدار قدیمی رو از
     DB پاک نمی‌کرد — همون کلاس باگِ `isset`/`ConvertEmptyStringsToNull`
     که در «برچسب سفید»/«ماوس جادویی» پیدا شده بود؛ جزئیات در
     applySeoLabelsSettings(). این بخش هیچ کاشی GSE/`.pbc-grid` ندارد،
     پس نیازی به JS جدا (۴.۹) نبود.
     طبق عکس کاربر: ۳ دراپ‌داون تگ HTML + سوییچ «متا تگ‌های سئو»
     (پیش‌فرض **فعال**، برخلاف اکثر سوییچ‌های این پنل) + دو textarea که
     فقط وقتی سوییچ فعاله نشون داده می‌شن. علامت سوال طبق قانون سراسری
     این پنل حذف شد.
     ⚠️ Honest Gap (مستند شده در audit ۲۰۲۶-۱۰-۰۶، قبلاً هیچ‌جا نوشته
     نشده بود): هر ۳ دراپ‌داون تگ HTML (عنوان صفحه/ابزارک‌ها/ابزارک‌های
     فوتر) فقط UI+ذخیره‌ن — با grep سراسری پروژه تأیید شد هیچ renderer
     واقعی‌ای این سه فیلد رو نمی‌خونه (برخلاف سوییچ متا/توضیحات/کلیدواژه
     که واقعاً meta description و meta keywords رو در `<head>` کنترل
     می‌کنن، تأیید شده با تست end-to-end واقعی + یک تست Pest از قبل
     موجود). پیش‌نمایش زنده هم عمداً برای هیچ‌کدوم از ۶ فیلد این بخش
     سیم‌کشی نشده — سوییچ/توضیحات/کلیدواژه فقط روی تگ‌های `<meta>` داخل
     `<head>` اثر می‌ذارن که در آیفریم preview هیچ نمایش بصری قابل‌دیدنی
     ندارن، پس «پیش‌نمایش زنده» برای این سه معنی نداره (نه این‌که عمداً
     حذف شده باشه). --}}
@php
    $seoTagOptions = ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'p' => 'P', 'div' => 'Div'];
@endphp
<div class="pbc-page" data-page="general-seo-labels">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>برچسب‌های سئو و عنوان</span></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان صفحه</span>
            <select class="pbc-select" id="pbcSeoPageTitleTag">
                @foreach($seoTagOptions as $stVal => $stLabel)
                    <option value="{{ $stVal }}" @selected($settings['seo_page_title_tag'] === $stVal)>{{ $stLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان ابزارک‌ها</span>
            <select class="pbc-select" id="pbcSeoWidgetsTitleTag">
                @foreach($seoTagOptions as $stVal => $stLabel)
                    <option value="{{ $stVal }}" @selected($settings['seo_widgets_title_tag'] === $stVal)>{{ $stLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان ابزارک‌های فوتر</span>
            <select class="pbc-select" id="pbcSeoFooterWidgetsTitleTag">
                @foreach($seoTagOptions as $stVal => $stLabel)
                    <option value="{{ $stVal }}" @selected($settings['seo_footer_widgets_title_tag'] === $stVal)>{{ $stLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>متا تگ‌های سئو</span>
            <label class="pbc-switch">
                <input type="checkbox" id="pbcSeoMetaTagsEnabled" {{ $settings['seo_meta_tags_enabled'] ? 'checked' : '' }}>
                <span class="pbc-switch-track"></span>
            </label>
        </div>
    </div>

    <div id="pbcSeoMetaFields" style="{{ $settings['seo_meta_tags_enabled'] ? '' : 'display:none' }}">
        <div class="pbc-field">
            <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">توضیحات کوتاه</label>
            <textarea class="pbc-color-hex" id="pbcSeoShortDescription" rows="4" style="width:100%;resize:vertical;min-height:80px">{{ $settings['seo_short_description'] }}</textarea>
        </div>
        <div class="pbc-field">
            <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">کلید واژه‌ها</label>
            <textarea class="pbc-color-hex" id="pbcSeoKeywords" rows="4" style="width:100%;resize:vertical;min-height:80px">{{ $settings['seo_keywords'] }}</textarea>
        </div>
    </div>
</div>
