{{-- ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         همین فایل (دقیقاً معادل «Reading Settings»ی وردپرس. برخلاف وردپرس (که
                            با دو برگه‌ی seed‌شده‌ی «خانه»/«وبلاگ» نصب می‌شه)، این پروژه چنین
                            برگه‌های پیش‌فرضی نداره — پس دو دراپ‌داون پیش‌فرضشون خالی («~ انتخاب ~»)
                            می‌مونه، نه یک برگه‌ی جعلی؛ متن راهنمای بالا هم دقیقاً همین پیش‌نیاز رو
                            توضیح می‌ده.)
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/home-settings.js (کلیدهای
                            draft + رادیو/دو دراپ‌داون + پیش‌نمایش زنده‌ی query-reload آیفریم؛ بدون
                            GSE_TARGETS، بدون resend چون مکانیزم پیش‌نمایش postMessage نیست)
     ③ ذخیره (PHP):         BootstrapCustomizerController — homeSettingsDefaults() /
                            homeSettingsRules() / applyHomeSettings()
     ④ رندر روی سایت:       App\Http\Controllers\Front\HomepageResolver::render() («آخرین نوشته‌ها»
                            در برابر «برگه ایستا») + App\Http\Controllers\Front\PageController::show()
                            (اثر واقعی «برگه نوشته‌ها»)؛ پیش‌نمایش زنده‌ی امن فقط برای ادمین/سوپرادمین
                            (`bs_pv_display`/`bs_pv_front` query، چک نقش در HomepageResolver)
     نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/draft-spread/init-call در بوت‌استرپ کاستومایزر.js (دو نقطه‌ی قبلاً جدا، این audit آن‌ها را
     در یک initHomeSettingsSection() ادغام کرد — ترتیب واقعی DOM-event بی‌اثر بود، چون listenerها روی
     المان‌های مجزا بودن).

     audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸؛ audit اول ۲۰۲۶-۱۰-۰۴ با سطح ۴.۸ بود — Blade partial
     + ۳ متد خصوصی PHP، بدون جداسازی JS چون آن‌موقع هنوز ۴.۱۰ تعریف نشده بود). با تست end-to-end واقعی
     (مرورگر) دوباره تأیید شد: بدون باگ کد در خودِ این فیچر. جزئیات کامل در CHANGELOG-ARCHIVE.md. --}}
@php
    $renderHomePageOptions = function ($currentValue) use ($settings) {
        $html = '<option value=""' . ($currentValue === '' ? ' selected' : '') . '>~ انتخاب ~</option>';
        foreach ($settings['home_pages'] as $p) {
            $val = 'page:' . $p->id;
            $html .= '<option value="' . $val . '"' . ($currentValue === $val ? ' selected' : '') . '>' . e($p->title) . '</option>';
        }
        return $html;
    };
@endphp
<div class="pbc-page" data-page="home-settings">
    <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>تنظیمات صفحه خانه</span></div>

    <p class="pbc-info-note">
        می‌توانید انتخاب کنید که چه چیزی در صفحه خانه سایت‌تان نمایش
        داده شود. آن می‌تواند نوشته‌ها در ترتیب زمانی معکوس (بلاگ
        کلاسیک)، یا برگه ایستا/ثابت باشد. برای تنظیم یک صفحه خانه
        ایستا، ابتدا نیاز به ایجاد دو برگه دارید. یکی صفحه خانه
        خواهد شد، و دیگری جایی که نوشته‌های شما نمایش داده خواهد شد.
    </p>

    <div class="pbc-section-title">صفحه اصلی شما نمایش داده می‌شود</div>
    <div style="padding:0 16px 12px">
        <label class="pbc-home-radio-row">
            <input type="radio" name="pbcHomeDisplayRadio" value="latest-posts" {{ $settings['home_display'] === 'latest-posts' ? 'checked' : '' }}>
            <span>آخرین نوشته‌های شما</span>
        </label>
        <label class="pbc-home-radio-row">
            <input type="radio" name="pbcHomeDisplayRadio" value="static-page" {{ $settings['home_display'] === 'static-page' ? 'checked' : '' }}>
            <span>برگه ایستا</span>
        </label>
    </div>

    <div id="pbcHomeStaticFields" style="{{ $settings['home_display'] === 'static-page' ? '' : 'display:none' }}">
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>صفحه نخست</span>
                <select class="pbc-select" id="pbcHomeFrontPageSelect">{!! $renderHomePageOptions($settings['home_front_page']) !!}</select>
            </div>
            <a href="{{ route('admin.pages.create') }}" target="_blank" rel="noopener" class="pbc-add-page-link">+ افزودن برگه جدید</a>
        </div>
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>برگه نوشته‌ها</span>
                <select class="pbc-select" id="pbcHomePostsPageSelect">{!! $renderHomePageOptions($settings['home_posts_page']) !!}</select>
            </div>
            <a href="{{ route('admin.pages.create') }}" target="_blank" rel="noopener" class="pbc-add-page-link">+ افزودن برگه جدید</a>
        </div>
    </div>
</div>
