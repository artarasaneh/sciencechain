{{-- ═══ عمومی ‹ صفحه خطا ۴۰۴ ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/page-404.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/page-404.js (page404PreviewUrl در showPage هم صدا زده می‌شه)
     ③ ذخیره (PHP):         BootstrapCustomizerController — page404Defaults() / page404Rules() / applyPage404Settings()
     ④ منطق سایت:          app/Support/Page404.php («برگه ۴۰۴»)؛ رندر: resources/themes/bootstrap-classic/views/errors/404.blade.php
        آدرس مستقیم برگه ۴۰۴: Front\PageController؛ نقشه‌ی سایت: Front\SitemapController؛ fallback سراسری: AppServiceProvider (booted)
        برگه‌ی پیش‌فرض: database/migrations/2026_10_15_000001_create_default_404_page.php
     ⑥ پیش‌نمایش زنده‌ی سایت: frontend/partials/_page_404_preview.blade.php
     ⑦ تست:                 tests/Feature/Page404Test.php
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php (+ window.pbcInitial*
     همین بخش بالای همان فایل)؛ import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
{{-- ═══ سطح ۳ — عمومی ‹ صفحه خطا ۴۰۴ (Capture #198) ═══
     طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا شده
     (audit کامل + تست end-to-end واقعی + ۱ باگ واقعی رفع شد: پیش‌نمایش
     زنده‌ی «توضیحات»/«دکمه» سیم‌کشی شده بود ولی آیفریم هیچ‌وقت روی یک
     ۴۰۴ واقعی نمی‌رفت — ۲۰۲۶-۱۰-۰۶).
     یادداشت راهنما (طبق مرجع Xtra — توضیح در بالای همین فایل که مکانیزم
     واقعی این پروژه فرق داره، همچنان صادقه) + ۳ فیلد واقعی: «عنوان»
     (غیرقابل‌ویرایش، همیشه ۴۰۴ — دقیقاً مثل مرجع که این باکس رو
     غیرفعال/خاکستری نشون می‌داد)، «توضیحات» و «دکمه» که این‌بار برخلاف
     نوار کناری/ابزارک‌ها واقعاً به `errors/404.blade.php` همین قالب
     وصل شدن (چون اون فایل از قبل وجود داره و متن/دکمه‌اش قبلاً هاردکد
     بود). --}}
<div class="pbc-page" data-page="general-404">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>صفحه خطا ۴۰۴</span></div>
    {{-- 🐛 متن قبلی (کپی قالب Xtra: «صفحه‌ای با نامک page-404 بسازید و پیش‌نویس کنید») وعده‌ی یک قابلیت
         پیاده‌نشده بود؛ حالا «برگه ۴۰۴» واقعی است (App\Support\Page404 — audit «عمومی» ۲۰۲۶-۱۰-۱۵). --}}
    <p class="pbc-info-note">
        برای صفحه‌ی ۴۰۴ دلخواه، یک برگه بسازید (پیش‌نویس یا منتشرشده) و از «برگه ۴۰۴» انتخابش کنید؛
        هر آدرس اشتباه یا لینک شکسته همان برگه را با کد ۴۰۴ نشان می‌دهد.
    </p>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>برگه ۴۰۴</span>
            <select class="pbc-select" id="pbc404PageSelect">
                <option value="" @selected($settings['page_404_page'] === '')>~ پیش‌فرض قالب ~</option>
                @foreach($settings['home_pages'] as $bs404P)
                    <option value="page:{{ $bs404P->id }}" @selected($settings['page_404_page'] === 'page:' . $bs404P->id)>{{ $bs404P->title }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- فقط برای ۴۰۴ پیش‌فرض قالب؛ با انتخاب یک برگه، کل محتوا از همان برگه می‌آید --}}
    <div id="pbc404DefaultFields" style="{{ $settings['page_404_page'] === '' ? '' : 'display:none' }}">
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>عنوان</span>
                <input type="text" class="pbc-color-hex" value="۴۰۴" disabled style="flex:none;width:90px;text-align:center;opacity:.6;cursor:not-allowed">
            </div>
        </div>

        <div class="pbc-field">
            <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">توضیحات</label>
            <textarea class="pbc-color-hex" id="pbc404Description" rows="3" style="width:100%;resize:vertical;text-align:right;min-height:70px">{{ $settings['page_404_description'] }}</textarea>
        </div>

        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>دکمه</span>
                <input type="text" class="pbc-color-hex" id="pbc404ButtonText" style="flex:1;max-width:160px" value="{{ $settings['page_404_button_text'] }}">
            </div>
        </div>
    </div>
</div>
