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

    /* ──────────────── لوگو ────────────────
       طبق تصمیم صریح کاربر («سربرگ ‹ لوگو»، ۲۰۲۶-۰۹-۱۳): این قالب باید
       اجازه بده کاربر یک لوگوی مختص به همین قالب ست کنه که جایگزین
       لوگوی پیش‌فرض/سراسری سایت (`header_logo`) بشه — نه یک Setting
       کاملاً بی‌اثر. اگه override (بوت‌استرپ‌محورِ data-URI) ست شده
       باشه، همون اولویت داره؛ وگرنه به همون لوگوی سراسری قدیمی fallback
       می‌شه (رفتار قبلی، دست‌نخورده). */
    try {
        $bsLogoOverride = \App\Models\Setting::get('bootstrap_theme_header_logo_override', '');
        if ($bsLogoOverride !== '') {
            $bsLogoUrl = $bsLogoOverride;
        } else {
            $bsHeaderLogoFile = \App\Models\Setting::get('header_logo');
            $bsLogoUrl = $bsHeaderLogoFile ? asset('uploads/branding/' . $bsHeaderLogoFile) : null;
        }
    } catch (\Throwable $e) {
        $bsLogoUrl = null;
    }

    /* ──────────────── لوگوی جایگزین ────────────────
       طبق تصمیم صریح کاربر (۲۰۲۶-۰۹-۱۳): المان «لوگوی جایگزین»ی نوار
       بالا از همون Setting «لوگوی جایگزین»ی صفحه‌ی «سربرگ ‹ لوگو»
       می‌خونه، نه یک آپلود مستقل جدید. اگه ست نشده باشه، فقط نام سایت
       (fallback متنی) نشون داده می‌شه — عیناً رفتار خودِ «لوگو». */
    try {
        $bsLogoAltUrl = \App\Models\Setting::get('bootstrap_theme_header_logo_alt_image', '') ?: null;
    } catch (\Throwable $e) {
        $bsLogoAltUrl = null;
    }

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
    // «سربرگ ‹ موبایل»: نوار المان‌های موبایل + محتوای برگه‌ی قبل/بعد (فقط زیر lg)
    $bsMobBar = bs_render_bar('mobile_header', 'mobilehdr');
    $bsMobPage = function (string $key): string {
        $v = (string) \App\Models\Setting::get('bootstrap_theme_mobile_header_' . $key, 'default');
        return str_starts_with($v, 'page:') ? (string) \App\Models\Page::where('id', (int) substr($v, 5))->where('status', 'published')->value('content') : '';
    };
@endphp
<div id="bsMobBefore" class="d-lg-none">{!! $bsMobPage('before') !!}</div>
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
            <a class="navbar-brand fw-bold fs-4" href="{{ url('/') }}">
                @if($bsLogoUrl)
                    <img src="{{ $bsLogoUrl }}" alt="{{ bs_site_title() }}" style="max-height:44px;">
                @else
                    {{ bs_site_title() }}
                @endif
            </a>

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
<div id="bsMobAfter" class="d-lg-none">{!! $bsMobPage('after') !!}</div>
{!! bs_render_bar('header_bottom', 'bottombar') !!}
</div>

{{-- منوی موبایل (Bootstrap Offcanvas) --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="bsMobileMenu" aria-labelledby="bsMobileMenuLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="bsMobileMenuLabel">منو</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="بستن"></button>
    </div>
    @php
        $bsMmSearch = filter_var(\App\Models\Setting::get('bootstrap_theme_mobile_above_search_form_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $bsMmAccount = filter_var(\App\Models\Setting::get('bootstrap_theme_mobile_above_account_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $bsMmSocial = filter_var(\App\Models\Setting::get('bootstrap_theme_mobile_below_social_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $bsMmMode = \App\Models\Setting::get('bootstrap_theme_mobile_below_color_mode', 'default');
        $bsMmText = (string) \App\Models\Setting::get('bootstrap_theme_mobile_below_custom_text', '© ' . date('Y'));
        $bsMmNets = json_decode((string) \App\Models\Setting::get('bootstrap_theme_header_social_networks', '[]'), true);
        $bsMmModeCls = $bsMmMode !== 'default' && $bsMmMode !== 'disabled' ? $bsMmMode : 'primary-bg';
    @endphp
    <div class="offcanvas-body">
        <div class="bs-mm-above mb-3">
            {{-- «فرم جستجوی سربرگ» — فرم مخفی (داخل بوم خاموش)؛ با تأخیر رندر در template (App\Support\HeaderSearchForm) --}}
            @php $bsHsDefer = \App\Support\HeaderSearchForm::delayEnabled(); @endphp
            @if($bsHsDefer)<template class="bs-hs-tpl">@endif
            <form action="{{ route('search') }}" method="GET" class="d-flex mb-3 bs-mm-search" role="search" @if(! $bsMmSearch) style="display:none !important" @endif>
                <input type="search" name="q" class="form-control" placeholder="جستجو...">
            </form>
            @if($bsHsDefer)</template>@endif
            <div class="bs-mm-account" @if(! $bsMmAccount) style="display:none" @endif>
                @auth
                    <a href="{{ $shopActive && \Illuminate\Support\Facades\Route::has('shop.account.dashboard') ? route('shop.account.dashboard') : '#' }}" class="btn btn-outline-secondary w-100 mb-2"><i class="fa-regular fa-user bs-mm-account-icon"></i> حساب کاربری</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary w-100 mb-2"><i class="fa-regular fa-user bs-mm-account-icon"></i> ورود / ثبت‌نام</a>
                @endauth
            </div>
        </div>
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
        <div class="bs-mm-below">
            <div class="bs-mm-social-wrap" @if(! $bsMmSocial) style="display:none" @endif>
                <div class="bs-mm-social d-flex flex-wrap gap-2 bs-share-mode-{{ $bsMmModeCls }} {{ $bsMmMode === 'disabled' ? 'bs-mm-plain' : '' }}">
                    @foreach(is_array($bsMmNets) ? $bsMmNets : [] as $n)
                        <a href="{{ ($n['link'] ?? '') !== '' ? $n['link'] : '#' }}" target="_blank" rel="noopener" class="bs-share-icon" title="{{ $n['title'] ?? '' }}" style="--bs-share-brand:#6c757d">
                            @if(($n['type'] ?? 'icon') === 'image' && ! empty($n['image']))<img src="{{ $n['image'] }}" alt="" style="height:1.2em">@else<i class="{{ $n['icon'] ?? 'fa-brands fa-facebook-f' }}"></i>@endif
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="bs-mm-below-text small text-center mt-3">{{ $bsMmText }}</div>
        </div>
    </div>
</div>
