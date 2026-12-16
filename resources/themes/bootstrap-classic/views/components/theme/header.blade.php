@php
    use App\Services\MenuService;

    /* ──────────────── وضعیت فعال‌سازی ماژول‌ها ────────────────
       هدر روی هر صفحه‌ی سایت رندر می‌شود، پس هر route('shop.*') بدون گارد
       اگر Shop غیرفعال باشد کل سایت را 500 می‌کند. */
    $shopActive = module_active('shop');

    /* ──────────────── سبد خرید ──────────────── */
    if ($shopActive) {
        try {
            $cartSvc   = app(\Modules\Shop\Services\CartService::class);
            $cartCount = $cartSvc->count();
            $miniCart  = $cartSvc->getCart();
            $miniItems = $miniCart->items->take(4);
            $miniTotal = $miniCart->subtotal();
        } catch (\Throwable $e) {
            $cartCount = 0;
            $miniItems = collect();
            $miniTotal = 0;
        }
    } else {
        $cartCount = 0;
        $miniItems = collect();
        $miniTotal = 0;
    }

    /* ──────────────── منوی اصلی ──────────────── */
    try {
        $menuSvc  = app(MenuService::class);
        $mainMenu = $menuSvc->getByLocation('main_menu');
        if (empty($mainMenu)) {
            $mainMenu = $menuSvc->defaultMainMenu();
        }
    } catch (\Throwable $e) {
        $mainMenu = [];
    }

    /* ──────────────── لوگو / لوگوی جایگزین ────────────────
       «سربرگ ‹ لوگو» — منطق کامل (override قالب، fallback سراسری، لوگوی
       جایگزین) در App\Support\HeaderLogo. فهرست همه‌ی فایل‌های این بخش:
       بالای resources/views/admin/themes/bootstrap-customizer/header-logo.blade.php */
    $bsLogoUrl = \App\Support\HeaderLogo::url();
    $bsLogoAltUrl = \App\Support\HeaderLogo::altUrl();

    /* ──────────────── سربرگ‌ساز آرت‌منتور (برگه‌ی __header__) ────────────────
       ۲۰۲۶-۱۲-۰۸ (تصمیم کاربر: «مثل پاورقی روی سایت نمایش داده شود»): اگر سربرگ‌ساز محتوا دارد، جای
       <header> پیش‌فرض قالب (لوگو/منو/سبد) رندر می‌شود — دقیقاً مثل پاورقی‌ساز در frontend/partials/_footer.blade.php؛
       نوار بالا، محتوای قبل/بعد موبایل و «الگوی دلخواه» سربرگ مثل قبل‌اند. تا امروز فقط سربرگ قالب حذف‌شده‌ی
       RedParts این برگه را می‌خواند، پس سربرگ‌ساز روی هیچ صفحه‌ای دیده نمی‌شد.
       کانواس ویرایشگر سربرگ‌ساز (PageBuilderController::canvasFrame ⇒ $pbCanvasHeader): بخش‌ها را ویرایشگر
       جای همین کانتینرها تزریق می‌کند (نشانگر pb-canvas-anchor)، حتی وقتی سربرگ هنوز خالی است. */
    $pbCanvasHeader = !empty($pbCanvasHeader);
    try {
        $headerBuilderPage = \App\Models\Page::where('slug', '__header__')->first();
        $hasBuilderHeader  = $pbCanvasHeader || (!empty($headerBuilderPage?->config['containers']) && module_active('art-mentor'));
    } catch (\Throwable $e) {
        $hasBuilderHeader  = false;
        $headerBuilderPage = null;
    }

    /* ──────────────── سربرگ ‹ نوار بالا ────────────────
       «سربرگ ‹ سربرگ (نوار بالا)» — داده‌ی سه ناحیه در App\Support\HeaderTopbar، markup در
       frontend/partials/_header_topbar.blade.php. فهرست همه‌ی فایل‌های این بخش: بالای
       resources/views/admin/themes/bootstrap-customizer/header-topbar.blade.php */
@endphp

@include('frontend.partials._header_extra_banner')
{{-- «عنوان و راهنمای مسیر ‹ موقعیت سربرگ: سربرگ بعد از عنوان» — نوار عنوان (از _title_bar با @push) این‌جا، بالای سربرگ --}}
@stack('bsTitleBarTop')
@php
    // 🐛 یک برگه برای هر دو دراپ‌داون قبلاً دو بار رندر می‌شد ⇒ idهای تکراری ویجت‌های آرت‌منتور (همون باگ
    // «پاورقی ‹ الگوی دلخواه»، frontend/partials/_footer.blade.php) ⇒ یک بار، در #bsHdrPatDesk بدون کلاس نقطه‌شکست.
    // آینه‌ی JS: شاخه‌ی header_pattern/footer_pattern در listener لایوت.
    $bsHpDeskV = (string) \App\Models\Setting::get('bootstrap_theme_header_pattern_select', 'default');
    $bsHpSame = $bsHpDeskV !== 'default' && $bsHpDeskV === (string) \App\Models\Setting::get('bootstrap_theme_header_pattern_tablet_mobile', 'default');
    $bsHpDesk = bs_pattern_html('header_pattern_select');
    $bsHpMob = $bsHpSame ? '' : bs_pattern_html('header_pattern_tablet_mobile');
    // ۲۰۲۶-۱۱-۱۰ (کاهش حجم HTML) — دقیقاً همان قاعده‌ی $bsFpSkipDefault پاورقی (frontend/partials/_footer.blade.php):
    // الگو روی همه‌ی اندازه‌ها ⇒ سربرگ پیش‌فرض (~۲۰KB، همیشه d-none) و منوی کشویی #bsMobileMenu (~۳۴KB، کل منوی اصلی؛
    // فقط دکمه‌های داخل همین سربرگ پنهان بازش می‌کنن) برای بازدیدکننده رندر نمی‌شن. برای مدیر می‌مونن چون پیش‌نمایش
    // زنده‌ی کاستومایزر برای برگشت به «پیش‌فرض» و بخش‌های دیگه‌ی سربرگ به همین DOM نیاز داره.
    $bsHpSkipDefault = $bsHpDesk !== '' && ($bsHpSame || $bsHpMob !== '')
        && ! (auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']))
        && ! $pbCanvasHeader;
@endphp
<div id="bsHdrPatDesk" class="{{ $bsHpSame ? '' : 'd-none d-lg-block' }}">{!! $bsHpDesk !!}</div>
<div id="bsHdrPatMob" class="d-lg-none">{!! $bsHpMob !!}</div>
<div id="bsHdrDefault" class="bs-pat-default {{ bs_pattern_classes($bsHpDesk !== '', $bsHpSame ? $bsHpDesk !== '' : $bsHpMob !== '') }}">
@unless($bsHpSkipDefault)
@include('frontend.partials._header_topbar')

@php
    $bsMainBar = bs_render_bar('header_main', 'main');
    // «سربرگ ‹ موبایل»: نوار المان‌های موبایل + محتوای برگه‌ی قبل/بعد (فقط زیر lg — App\Support\HeaderMobile::pageHtml())
    $bsMobBar = bs_render_bar('mobile_header', 'mobilehdr');
@endphp
<div id="bsMobBefore" class="d-lg-none">{!! \App\Support\HeaderMobile::pageHtml('before') !!}</div>
@if($hasBuilderHeader)
    @include('artmentor::partials._render_functions')
    @php
        $hbContainers = $pbCanvasHeader ? [] : $headerBuilderPage->config['containers'];
    @endphp
    {!! \App\Support\BuilderRuntime::open() !!}{{-- runtime تعاملی ویجت‌ها (app/Support/BuilderRuntime.php) --}}
    @unless($pbCanvasHeader){{-- در کانواس CSS را ویرایشگر در <head> می‌گذارد (#pb-canvas-*-css) --}}
    <style>
        {!! pbBuildResponsiveCss($hbContainers) !!}
        {!! pbBuildCustomCss($hbContainers) !!}
    </style>
    @endunless
    <header class="site-header bsc-builder-header" data-pb-page="{{ $headerBuilderPage?->id }}">
        @if($pbCanvasHeader)
            <template id="pb-canvas-anchor"></template>
        @endif
        @foreach($hbContainers as $container)
            {!! renderContainer($container) !!}
        @endforeach
    </header>
@else
<header class="bsc-main-header border-bottom bg-body">
    @if($bsMobBar !== '')
        <div class="d-lg-none d-flex align-items-center bsc-mob-wrap">{!! preg_replace('/^<div class="bsc-topbar /', '<div class="flex-grow-1 bsc-topbar ', $bsMobBar, 1) !!}<button class="navbar-toggler m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#bsMobileMenu" aria-controls="bsMobileMenu" aria-label="باز کردن منو"><span class="navbar-toggler-icon"></span></button></div>
    @endif
    @if($bsMainBar !== '')
        {!! $bsMainBar !!}
        <button class="navbar-toggler d-lg-none m-2 bsc-main-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#bsMobileMenu" aria-controls="bsMobileMenu" aria-label="باز کردن منو"><span class="navbar-toggler-icon"></span></button>
    @endif
    <nav class="navbar navbar-expand-lg bg-body py-3 {{ $bsMobBar !== '' ? 'd-none d-lg-block' : '' }}" @if($bsMainBar !== '') style="display:none" @endif>
        <div class="container">
            @include('frontend.partials._header_logo_brand')

            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#bsMobileMenu" aria-controls="bsMobileMenu" aria-label="باز کردن منو">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse d-none d-lg-flex">
                {{-- 🐛 رفع شد (audit «فهرست‌ها» ۲۰۲۶-۱۰-۱۷): این navbar پیش‌فرض قبلاً فقط ۲ سطح منو رندر
                     می‌کرد (سطح سوم آیتم‌ها گم می‌شد). کلاس bsc-el-menu اضافه شد تا همون CSS/رندرر
                     سطح‌سومِ المان «منو»ی نوارها (bs_bar_menu_child_html، .bsc-el-level3) اینجا هم کار کند. --}}
                <ul class="navbar-nav bsc-el-menu mx-auto mb-0">
                    @foreach($mainMenu as $item)
                        @if(\App\Support\MegaMenu::isMega($item))
                            {{-- «مگامنو» — رندر در App\Support\MegaMenu (منبع واحد) --}}
                            {!! \App\Support\MegaMenu::renderNavItem($item) !!}
                        @elseif(!empty($item['children']))
                            <li class="nav-item dropdown">
                                <a href="{{ $item['url'] ?? '#' }}"{!! bs_menu_link_attrs($item, 'nav-link dropdown-toggle') !!} role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    {!! bs_menu_label_html($item) !!}
                                </a>
                                <ul class="dropdown-menu">
                                    @foreach($item['children'] as $child)
                                        {!! bs_bar_menu_child_html(is_array($child) ? $child : []) !!}
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            <li class="nav-item">
                                <a href="{{ $item['url'] ?? '#' }}"{!! bs_menu_link_attrs($item, 'nav-link') !!}>{!! bs_menu_label_html($item) !!}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>

            <div class="d-none d-lg-flex align-items-center gap-3">
                {{-- جستجو --}}
                <form action="{{ route('search') }}" method="GET" class="d-flex" role="search">
                    <input type="search" name="q" class="form-control form-control-sm" placeholder="جستجو..." style="width:180px;" value="{{ request('q') }}">
                </form>

                {{-- حساب کاربری --}}
                @auth
                    <div class="dropdown">
                        <a href="#" class="text-dark" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-regular fa-user fs-5"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @if($shopActive && \Illuminate\Support\Facades\Route::has('shop.account.dashboard'))
                                <li><a class="dropdown-item" href="{{ route('shop.account.dashboard') }}">حساب کاربری</a></li>
                            @endif
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item">خروج</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-dark" title="ورود / ثبت‌نام">
                        <i class="fa-regular fa-user fs-5"></i>
                    </a>
                @endauth

                {{-- سبد خرید --}}
                @if($shopActive)
                    <div class="dropdown">
                        <a href="{{ route('shop.cart.index') }}" class="text-dark position-relative" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-cart-shopping fs-5"></i>
                            {{-- شمارنده همیشه در DOM است (وقتی صفر است پنهان) تا افزودن به سبد با ای‌جکس بتواند آن را به‌روز کند --}}
                            <span data-bs-cart-count class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary" style="font-size:.65rem;{{ $cartCount > 0 ? '' : 'display:none;' }}">{{ $cartCount }}</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end p-3" style="min-width:300px;">
                            @if($miniItems->isEmpty())
                                <p class="text-muted text-center mb-0">سبد خرید خالی است</p>
                            @else
                                @foreach($miniItems as $item)
                                    <div class="d-flex align-items-center gap-2 mb-2 pb-2 border-bottom">
                                        <img src="{{ $item->product->main_image_url ?? '' }}" alt="" width="44" height="44" style="object-fit:cover;border-radius:4px;">
                                        <div class="flex-grow-1 small">
                                            <div>{{ $item->product->title ?? '' }}</div>
                                            {{-- قیمت همان قلم سبد (قیمت متغیرِ انتخاب‌شده)، نه قیمت پایه‌ی محصول؛ جمع کل هم از همین قیمت‌ها است --}}
                                            <div class="text-muted">{{ \App\Support\Price::number($item->quantity) }} × {{ \App\Support\Price::format($item->price) }}</div>
                                        </div>
                                    </div>
                                @endforeach
                                <div class="d-flex justify-content-between fw-bold small mb-2">
                                    <span>جمع کل</span>
                                    <span>{{ \App\Support\Price::format($miniTotal) }}</span>
                                </div>
                                <a href="{{ route('shop.cart.index') }}" class="btn btn-outline-primary btn-sm w-100">مشاهده سبد خرید</a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </nav>
</header>
@endif
<div id="bsMobAfter" class="d-lg-none">{!! \App\Support\HeaderMobile::pageHtml('after') !!}</div>
{!! bs_render_bar('header_bottom', 'bottombar') !!}
@endunless
</div>
{{-- «سربرگ ‹ سربرگ (تنظیمات بیشتر)» ‹ «پیشخوان اضافی سربرگ» (بعد از کل سربرگ پیش‌فرض، مستقل از الگوهای دلخواه) --}}
@include('frontend.partials._header_extra_dashboard')

{{-- منوی موبایل (Bootstrap Offcanvas) — فقط همراه سربرگ پیش‌فرض ($bsHpSkipDefault بالا) --}}
@unless($bsHpSkipDefault)
<div class="offcanvas offcanvas-end" tabindex="-1" id="bsMobileMenu" aria-labelledby="bsMobileMenuLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="bsMobileMenuLabel">منو</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="بستن"></button>
    </div>
    @php
        // «سربرگ ‹ سربرگ (موبایل)» — App\Support\HeaderMobile (markup: _header_mobile_offcanvas_above/below)
        $bsMmSearch = \App\Support\HeaderMobile::searchEnabled();
        $bsMmAccount = \App\Support\HeaderMobile::accountEnabled();
        $bsMmSocial = \App\Support\HeaderMobile::socialEnabled();
        $bsMmMode = \App\Support\HeaderMobile::colorMode();
        $bsMmText = \App\Support\HeaderMobile::customText();
        $bsMmNets = \App\Support\HeaderSocial::networks();
        // «حالت رنگ» موبایل اولویت داره؛ روی «پیش‌فرض»، حالت رنگ «شبکه‌های اجتماعی» (App\Support\HeaderSocial)
        $bsMmModeCls = \App\Support\HeaderSocial::mobileModeClass($bsMmMode);
    @endphp
    <div class="offcanvas-body">
        @include('frontend.partials._header_mobile_offcanvas_above')
        @php
            // منوی موبایل: فهرست مکان «mobile_menu» اگر ساخته شده باشد، وگرنه منوی اصلی
            $bsMobileMenu = $menuSvc->getByLocation('mobile_menu') ?: $mainMenu;
        @endphp
        <ul class="list-unstyled bs-mm-list">
            @foreach($bsMobileMenu as $item)
                <li class="mb-1">
                    <a href="{{ $item['url'] ?? '#' }}"{!! bs_menu_link_attrs($item, 'd-block py-2 text-decoration-none fw-semibold bs-mm-item') !!}>{!! bs_menu_label_html($item) !!}</a>
                    @if(\App\Support\MegaMenu::isMega($item))
                        {!! \App\Support\MegaMenu::renderMobileChildren($item) !!}
                    @elseif(!empty($item['children']))
                        <ul class="list-unstyled ps-3">
                            @foreach($item['children'] as $child)
                                <li>
                                    <a href="{{ $child['url'] ?? '#' }}"{!! bs_menu_link_attrs($child, 'd-block py-1 text-decoration-none bs-mm-sub') !!}>{!! bs_menu_label_html($child) !!}</a>
                                    {{-- 🐛 رفع شد (audit «فهرست‌ها» ۲۰۲۶-۱۰-۱۷): سطح سوم منوی موبایل قبلاً اصلاً رندر نمی‌شد. --}}
                                    @if(!empty($child['children']) && is_array($child['children']))
                                        <ul class="list-unstyled ps-3">
                                            @foreach($child['children'] as $grandchild)
                                                <li><a href="{{ $grandchild['url'] ?? '#' }}"{!! bs_menu_link_attrs(is_array($grandchild) ? $grandchild : [], 'd-block py-1 text-decoration-none bs-mm-sub') !!}>{!! bs_menu_label_html(is_array($grandchild) ? $grandchild : []) !!}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
        <hr>
        @if($shopActive)
            <a href="{{ route('shop.cart.index') }}" class="btn btn-primary w-100 mb-3">سبد خرید (<span data-bs-cart-count-text>{{ $cartCount }}</span>)</a>
        @endif
        @include('frontend.partials._header_mobile_offcanvas_below')
    </div>
</div>
@endunless
{{-- «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ سربرگ چسبان دلخواه (App\Support\HeaderCustomSticky) --}}
@include('frontend.partials._header_custom_sticky')
