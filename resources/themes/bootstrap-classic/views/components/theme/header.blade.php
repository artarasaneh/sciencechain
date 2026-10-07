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

    /* ──────────────── سربرگ ‹ نوار بالا ────────────────
       طبق تصمیم صریح کاربر (۲۰۲۶-۰۹-۱۳): فعلاً فقط المان «لوگو» رندر
       واقعی داره (تنها نوعی که تا الان فیلدهاش مشخص شده)؛ همیشه هر ۳
       ناحیه رندر می‌شن (حتی خالی) تا پیش‌نمایش زنده همیشه یک container
       واقعی برای تزریق پیدا کنه. */
    try {
        $bsTopbarZones = [
            'left'   => json_decode(\App\Models\Setting::get('bootstrap_theme_header_topbar_left', '[]'), true) ?: [],
            'center' => json_decode(\App\Models\Setting::get('bootstrap_theme_header_topbar_center', '[]'), true) ?: [],
            'right'  => json_decode(\App\Models\Setting::get('bootstrap_theme_header_topbar_right', '[]'), true) ?: [],
        ];
    } catch (\Throwable $e) {
        $bsTopbarZones = ['left' => [], 'center' => [], 'right' => []];
    }
@endphp

@php
    // «بنر سربرگ» (سربرگ ‹ تنظیمات بیشتر): محتوای برگه‌ی انتخابی، وگرنه متن ساده
    $bsBnPage = bs_pattern_html('header_banner_select');
    $bsBnText = trim((string) \App\Models\Setting::get('bootstrap_theme_header_banner_content', ''));
    $bsBnIcon = trim((string) \App\Models\Setting::get('bootstrap_theme_header_banner_icon', ''));
    $bsBnAlways = filter_var(\App\Models\Setting::get('bootstrap_theme_header_banner_always_show', false), FILTER_VALIDATE_BOOLEAN);
    $bsBnHas = $bsBnPage !== '' || $bsBnText !== '';
@endphp
<div id="bsHdrBanner" class="bs-banner d-flex align-items-center justify-content-center gap-2 px-3 py-2" data-always="{{ $bsBnAlways ? 1 : 0 }}" @if(! $bsBnHas) hidden @endif>
    <i class="bs-banner-icon {{ $bsBnIcon }}" @if($bsBnIcon === '') hidden @endif></i>
    <div class="bs-banner-body flex-grow-1 text-center">@if($bsBnPage !== ''){!! $bsBnPage !!}@else{!! nl2br(e($bsBnText)) !!}@endif</div>
    <button type="button" class="btn-close bs-banner-close" aria-label="بستن" @if($bsBnAlways) hidden @endif></button>
</div>
<script>
(function () {
    var b = document.getElementById('bsHdrBanner'); if (!b || b.hidden || window.self !== window.top) return;
    var key = 'bsBannerClosed:' + (b.querySelector('.bs-banner-body').textContent || '').trim().slice(0, 60);
    if (b.getAttribute('data-always') !== '1') { try { if (localStorage.getItem(key) === '1') b.hidden = true; } catch (e) {} }
    b.querySelector('.bs-banner-close').addEventListener('click', function () { b.hidden = true; try { localStorage.setItem(key, '1'); } catch (e) {} });
})();
</script>
@php
    $bsHpDesk = bs_pattern_html('header_pattern_select');
    $bsHpMob = bs_pattern_html('header_pattern_tablet_mobile');
@endphp
<div id="bsHdrPatDesk" class="d-none d-lg-block">{!! $bsHpDesk !!}</div>
<div id="bsHdrPatMob" class="d-lg-none">{!! $bsHpMob !!}</div>
<div id="bsHdrDefault" class="bs-pat-default {{ bs_pattern_classes($bsHpDesk !== '', $bsHpMob !== '') }}">
<div class="bsc-topbar">
    <div class="bsc-topbar-zone bsc-topbar-left">
        @foreach($bsTopbarZones['left'] as $bsTbItem)
            {!! bs_render_topbar_element($bsTbItem, $bsLogoUrl, $bsLogoAltUrl, bs_site_title()) !!}
        @endforeach
    </div>
    <div class="bsc-topbar-zone bsc-topbar-center">
        @foreach($bsTopbarZones['center'] as $bsTbItem)
            {!! bs_render_topbar_element($bsTbItem, $bsLogoUrl, $bsLogoAltUrl, bs_site_title()) !!}
        @endforeach
    </div>
    <div class="bsc-topbar-zone bsc-topbar-right">
        @foreach($bsTopbarZones['right'] as $bsTbItem)
            {!! bs_render_topbar_element($bsTbItem, $bsLogoUrl, $bsLogoAltUrl, bs_site_title()) !!}
        @endforeach
    </div>
</div>

@php
    $bsMainBar = bs_render_bar('header_main', 'main');
    // «سربرگ ‹ موبایل»: نوار المان‌های موبایل + محتوای برگه‌ی قبل/بعد (فقط زیر lg — App\Support\HeaderMobile::pageHtml())
    $bsMobBar = bs_render_bar('mobile_header', 'mobilehdr');
@endphp
<div id="bsMobBefore" class="d-lg-none">{!! \App\Support\HeaderMobile::pageHtml('before') !!}</div>
<header class="bsc-main-header border-bottom bg-body">
    @if($bsMobBar !== '')
        <div class="d-lg-none d-flex align-items-center">{!! preg_replace('/^<div class="bsc-topbar /', '<div class="flex-grow-1 bsc-topbar ', $bsMobBar, 1) !!}<button class="navbar-toggler m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#bsMobileMenu" aria-controls="bsMobileMenu" aria-label="باز کردن منو"><span class="navbar-toggler-icon"></span></button></div>
    @endif
    @if($bsMainBar !== '')
        {!! $bsMainBar !!}
        <button class="navbar-toggler d-lg-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#bsMobileMenu" aria-controls="bsMobileMenu" aria-label="باز کردن منو"><span class="navbar-toggler-icon"></span></button>
    @endif
    <nav class="navbar navbar-expand-lg bg-body py-3 {{ $bsMobBar !== '' ? 'd-none d-lg-block' : '' }}" @if($bsMainBar !== '') style="display:none" @endif>
        <div class="container">
            @include('frontend.partials._header_logo_brand')

            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#bsMobileMenu" aria-controls="bsMobileMenu" aria-label="باز کردن منو">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse d-none d-lg-flex">
                <ul class="navbar-nav mx-auto mb-0">
                    @foreach($mainMenu as $item)
                        @if(\App\Support\MegaMenu::isMega($item))
                            {{-- «مگامنو» — رندر در App\Support\MegaMenu (منبع واحد) --}}
                            {!! \App\Support\MegaMenu::renderNavItem($item) !!}
                        @elseif(!empty($item['children']))
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="{{ $item['url'] ?? '#' }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    {{ $item['label'] ?? '' }}
                                </a>
                                <ul class="dropdown-menu">
                                    @foreach($item['children'] as $child)
                                        <li><a class="dropdown-item" href="{{ $child['url'] ?? '#' }}">{{ $child['label'] ?? '' }}</a></li>
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            <li class="nav-item">
                                <a class="nav-link" href="{{ $item['url'] ?? '#' }}">{{ $item['label'] ?? '' }}</a>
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
                                            <div class="text-muted">{{ $item->quantity }} × {{ number_format($item->product->price ?? 0) }} تومان</div>
                                        </div>
                                    </div>
                                @endforeach
                                <div class="d-flex justify-content-between fw-bold small mb-2">
                                    <span>جمع کل</span>
                                    <span>{{ number_format($miniTotal) }} تومان</span>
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
<div id="bsMobAfter" class="d-lg-none">{!! \App\Support\HeaderMobile::pageHtml('after') !!}</div>
{!! bs_render_bar('header_bottom', 'bottombar') !!}
</div>

{{-- منوی موبایل (Bootstrap Offcanvas) --}}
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
                    <a href="{{ $item['url'] ?? '#' }}" class="d-block py-2 text-decoration-none fw-semibold bs-mm-item">{{ $item['label'] ?? '' }}</a>
                    @if(\App\Support\MegaMenu::isMega($item))
                        {!! \App\Support\MegaMenu::renderMobileChildren($item) !!}
                    @elseif(!empty($item['children']))
                        <ul class="list-unstyled ps-3">
                            @foreach($item['children'] as $child)
                                <li><a href="{{ $child['url'] ?? '#' }}" class="d-block py-1 text-decoration-none bs-mm-sub">{{ $child['label'] ?? '' }}</a></li>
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
{{-- «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ سربرگ چسبان دلخواه (App\Support\HeaderCustomSticky) --}}
@include('frontend.partials._header_custom_sticky')
