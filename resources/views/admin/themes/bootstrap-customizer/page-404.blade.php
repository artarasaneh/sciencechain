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
    <p class="pbc-info-note">
        برای استفاده از یک صفحه ۴۰۴ سفارشی، صفحه جدیدی با عنوان
        «۴۰۴» و نامک (slug) «page-404» ایجاد کنید و آن را به
        صورت پیش‌نویس ذخیره نمایید.
    </p>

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
