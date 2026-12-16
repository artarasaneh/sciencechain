@php
/**
 * اگر صفحه __footer__ در ArtMentor ساخته شده، همان را رندر کن (یک ویژگی
 * سراسری سایت، مستقل از قالب فعال) — وگرنه فوتر پیش‌فرض این قالب.
 */
// کانواس ویرایشگر «پاورقی‌ساز» (PageBuilderController::canvasFrame): بخش‌ها را ویرایشگر جای همین
// کانتینرها تزریق می‌کند (نشانگر pb-canvas-anchor)، حتی وقتی پاورقی هنوز خالی است.
$pbCanvasFooter = !empty($pbCanvasFooter);
try {
    $footerBuilderPage = \App\Models\Page::where('slug', '__footer__')->first();
    $hasBuilderFooter  = $pbCanvasFooter || (!empty($footerBuilderPage?->config['containers']) && module_active('art-mentor'));
} catch (\Throwable $e) {
    $hasBuilderFooter  = false;
    $footerBuilderPage = null;
}
@endphp

@php
    // «پاورقی ‹ پاورقی (الگوی دلخواه)» — فهرست همه‌ی فایل‌های این بخش: بالای
    // resources/views/admin/themes/bootstrap-customizer/footer-pattern.blade.php
    // 🐛 یک برگه برای هر دو دراپ‌داون (تنها راه نمایش الگو روی همه‌ی دستگاه‌ها) قبلاً دو بار رندر می‌شد ⇒ idهای
    // تکراری ویجت‌های آرت‌منتور (منو/کاروسل/فهرست مطالب: getElementById نسخه‌ی پنهان دسکتاپ رو می‌گرفت و همبرگر
    // منو روی موبایل کار نمی‌کرد). حالا یک بار، در #bsFtrPatDesk بدون کلاس نقطه‌شکست. آینه‌ی JS: شاخه‌ی
    // footer_pattern در listener لایوت.
    $bsFpDeskV = (string) \App\Models\Setting::get('bootstrap_theme_footer_pattern_select', 'default');
    $bsFpSame = $bsFpDeskV !== 'default' && $bsFpDeskV === (string) \App\Models\Setting::get('bootstrap_theme_footer_pattern_tablet_mobile', 'default');
    $bsFpDesk = bs_pattern_html('footer_pattern_select');
    $bsFpMob = $bsFpSame ? '' : bs_pattern_html('footer_pattern_tablet_mobile');
    // الگو روی همه‌ی اندازه‌ها ⇒ پاورقی پیش‌فرض اصلاً رندر نمی‌شه (الگوی رایج theme builderها: قالب جایگزین، نه پنهان) —
    // قبلاً کامل رندر و با d-none پنهان می‌شد (کوئری ابزارک‌ها/نوارها + لینک‌های پنهان تکراری در HTML). فقط برای مدیر
    // (همون نقش‌های AdminMiddleware) رندر پنهانش می‌مونه، چون پیش‌نمایش زنده‌ی کاستومایزر برای برگشت به «پیش‌فرض»
    // بدون بارگذاری دوباره و برای پیش‌نمایش بخش‌های دیگه‌ی پاورقی به همین DOM نیاز داره.
    $bsFpSkipDefault = $bsFpDesk !== '' && ($bsFpSame || $bsFpMob !== '')
        && ! (auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']))
        && ! $pbCanvasFooter;
@endphp
<div id="bsFtrPatDesk" class="{{ $bsFpSame ? '' : 'd-none d-lg-block' }}">{!! bs_pattern_footer_landmark($bsFpDesk) !!}</div>
<div id="bsFtrPatMob" class="d-lg-none">{!! bs_pattern_footer_landmark($bsFpMob) !!}</div>
<div id="bsFtrDefault" class="bs-pat-default {{ bs_pattern_classes($bsFpDesk !== '', $bsFpSame ? $bsFpDesk !== '' : $bsFpMob !== '') }}">
@unless($bsFpSkipDefault)
{!! \App\Support\FooterBars::render('footer_top', 'foottop') !!}
@if($hasBuilderFooter)
    @include('artmentor::partials._render_functions')
    @php
        $fbContainers = $pbCanvasFooter ? [] : $footerBuilderPage->config['containers'];
        $fbRespCss    = pbBuildResponsiveCss($fbContainers);
        $fbCustomCss  = pbBuildCustomCss($fbContainers);
    @endphp
    {!! \App\Support\BuilderRuntime::open() !!}{{-- runtime تعاملی ویجت‌ها (app/Support/BuilderRuntime.php) --}}
    @unless($pbCanvasFooter){{-- در کانواس CSS را ویرایشگر در <head> می‌گذارد (#pb-canvas-*-css) --}}
    <style>
        {!! $fbRespCss !!}
        {!! $fbCustomCss !!}
    </style>
    @endunless
    <footer class="site-footer" data-pb-page="{{ $footerBuilderPage?->id }}">
    {{-- «پاورقی ‹ جداکننده» روی لبه‌ی بالای خودِ پاورقی (مدل Elementor، تصمیم کاربر ۲۰۲۶-۱۰-۱۶): شکل به رنگ صفحه روی پس‌زمینه‌ی
         پاورقی، زیر محتوا (بالای همه با «اولویت بالا؟»). CSS: .bs-fdiv-edge در layouts/app.blade.php --}}
    <div id="bsFooterDividerSlot" class="bs-fdiv-edge">{!! bs_divider_html('footer_divider', 'bsFooterDivider', 'bs-fdiv', 'var(--bs-body-bg)', 'top') !!}</div>
        @if($pbCanvasFooter)
            <template id="pb-canvas-anchor"></template>
        @endif
        @foreach($fbContainers as $container)
            {!! renderContainer($container) !!}
        @endforeach
    </footer>
@else
    {{--
        فوتر پیش‌فرض قالب بوت‌استرپ — محتوای ستون‌ها از همان سیستم Widget
        Manager موجود پروژه می‌آید (مدیریت از /admin/widgets)، فقط با
        مارک‌آپ Bootstrap بازطراحی شده.
    --}}
    <footer class="site-footer {{ bs_is_light_color((string) \App\Models\Setting::get('bootstrap_theme_footer_bg_color', '#212529')) ? 'bs-footer-light' : '' }} pt-5 pt-md-5 position-relative" style="overflow:hidden">
    {{-- «پاورقی ‹ جداکننده» روی لبه‌ی بالای خودِ پاورقی (مدل Elementor، تصمیم کاربر ۲۰۲۶-۱۰-۱۶): شکل به رنگ صفحه روی پس‌زمینه‌ی
         پاورقی، زیر محتوا (بالای همه با «اولویت بالا؟»). CSS: .bs-fdiv-edge در layouts/app.blade.php --}}
    <div id="bsFooterDividerSlot" class="bs-fdiv-edge">{!! bs_divider_html('footer_divider', 'bsFooterDivider', 'bs-fdiv', 'var(--bs-body-bg)', 'top') !!}</div>
                @include('frontend.partials._footer_widgets')

        <div class="border-top border-secondary-subtle mt-4">
            <div class="container py-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small bs-fmuted">
                <div>&copy; کپی‌رایت {{ date('Y') }} — کلیه حقوق این وب‌سایت برای {{ bs_site_title() }} محفوظ است.</div>
                {{-- «عمومی ‹ برچسب سفید» ‹ سازنده — App\Support\WhiteLabel::author()؛ پیش‌نمایش: _white_label_preview --}}
                @php $bsWlAuthor = \App\Support\WhiteLabel::author(); @endphp
                <div id="bsWlCredit">طراحی و توسعه توسط @if ($bsWlAuthor['link'] !== '')<a href="{{ $bsWlAuthor['link'] }}" target="_blank" rel="noopener">{{ $bsWlAuthor['name'] }}</a>@else<span>{{ $bsWlAuthor['name'] }}</span>@endif</div>
            </div>
        </div>
    </footer>
@endif
{!! \App\Support\FooterBars::render('footer_bottom', 'footbtm') !!}
@endunless
</div>

{{-- طبق قانون ۴.۱۰ RULES.md — «پاورقی ‹ پاورقی (تنظیمات بیشتر)» به یک partial مستقل منتقل شده. --}}
@include('frontend.partials._footer_extra')
