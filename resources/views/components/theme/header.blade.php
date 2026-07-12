@php
    use App\Services\MenuService;

    /* ──────────────── فاز ۰۸ — وضعیت فعال‌سازی ماژول‌ها ──────────────────
       هدر روی هر صفحه‌ی سایت رندر می‌شود (لایه‌ی master)، پس هر route('shop.*')
       بدون گارد، اگر Shop غیرفعال باشد، کل سایت را با RouteNotFoundException
       500 می‌کند — نه فقط صفحه اصلی. همین‌جا یک‌بار محاسبه می‌شود. */
    $shopActive       = module_active('shop');
    $aggregatorActive = module_active('aggregator');

    /* ──────────────── سبد خرید — فقط وقتی Shop فعال است ──────────────── */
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
       ذخیره‌شده در public/uploads/branding/ (نه storage/app/public) چون
       هاست اشتراکی SSH ندارد و symlink می‌تواند از کار بیفتد */
    try {
        $headerLogoFile = \App\Models\Setting::get('header_logo');
        $logoUrl = $headerLogoFile ? asset('uploads/branding/' . $headerLogoFile) : null;
    } catch (\Throwable $e) {
        $logoUrl = null;
    }
@endphp

{{-- ═══════════════════════════════════════════════════════
     Mobile Header
═══════════════════════════════════════════════════════ --}}
<header class="site__mobile-header">
    <div class="mobile-header">
        <div class="container">
            <div class="mobile-header__body">
                <button class="mobile-header__menu-button" type="button">
                    <svg width="18px" height="14px">
                        <path d="M-0,8L-0,6L18,6L18,8L-0,8ZM-0,-0L18,-0L18,2L-0,2L-0,-0ZM14,14L-0,14L-0,12L14,12L14,14Z" />
                    </svg>
                </button>
                <a class="mobile-header__logo" href="{{ route('home') }}">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ config('app.name') }}" style="max-height:30px;">
                    @else
                        <svg width="130" height="20">
                            <path class="mobile-header__logo-part-one" d="M40,19.9c-0.3,0-0.7,0.1-1,0.1h-4.5c-0.8,0-1.5-0.7-1.5-1.5v-17C33,0.7,33.7,0,34.5,0H39c0.3,0,0.7,0,1,0.1
c4.5,0.5,8,4.3,8,8.9v2C48,15.6,44.5,19.5,40,19.9z M44,9.5C44,6.7,41.8,4,39,4h-0.8C37.5,4,37,4.5,37,5.2v9.6
c0,0.7,0.5,1.2,1.2,1.2H39c2.8,0,5-2.7,5-5.5V9.5z M29.5,20h-11c-0.8,0-1.5-0.7-1.5-1.5v-17C17,0.7,17.7,0,18.5,0h11
C30.3,0,31,0.7,31,1.5v1C31,3.3,30.3,4,29.5,4H21v4h6.5C28.3,8,29,8.7,29,9.5v1c0,0.8-0.7,1.5-1.5,1.5H21v4h8.5
c0.8,0,1.5,0.7,1.5,1.5v1C31,19.3,30.3,20,29.5,20z M14.8,17.8c0.6,1-0.1,2.3-1.3,2.3h-2L8,14H4v4.5C4,19.3,3.3,20,2.5,20h-1
C0.7,20,0,19.3,0,18.5v-17C0,0.7,0.7,0,1.5,0H8c0.3,0,0.7,0,1,0.1c3.4,0.5,6,3.4,6,6.9c0,2.4-1.2,4.5-3.1,5.8L14.8,17.8z M9,4.2
C8.7,4.1,8.3,4,8,4H5C4.4,4,4,4.4,4,5v4c0,0.6,0.4,1,1,1h3c0.3,0,0.7-0.1,1-0.2c0.3-0.1,0.7-0.3,0.9-0.5C10.6,8.8,11,7.9,11,7
C11,5.7,10.2,4.6,9,4.2z"></path>
                            <path class="mobile-header__logo-part-two" d="M128.6,6h-1c-0.5,0-0.9-0.3-1.2-0.7c-0.2-0.3-0.4-0.6-0.8-0.8c-0.5-0.3-1.4-0.5-2.1-0.5c-1.5,0-2.8,0.9-2.8,2
c0,0.7,0.5,1.3,1.2,1.6c0.8,0.4,1.1,1.3,0.7,2.1l-0.4,0.9c-0.4,0.7-1.2,1-1.8,0.6c-0.6-0.3-1.2-0.7-1.6-1.2c-1-1.1-1.7-2.5-1.7-4
c0-3.3,2.9-6,6.5-6c2.8,0,5.5,1.7,6.4,4C130.3,4.9,129.6,6,128.6,6z M113.5,4H109v14.5c0,0.8-0.7,1.5-1.5,1.5h-1
c-0.8,0-1.5-0.7-1.5-1.5V4h-4.5C99.7,4,99,3.3,99,2.5v-1c0-0.8,0.7-1.5,1.5-1.5h13c0.8,0,1.5,0.7,1.5,1.5v1C115,3.3,114.3,4,113.5,4
z M97.8,17.8c0.6,1-0.1,2.3-1.3,2.3h-2L91,14h-4v4.5c0,0.8-0.7,1.5-1.5,1.5h-1c-0.8,0-1.5-0.7-1.5-1.5v-17C83,0.7,83.7,0,84.5,0H91
c0.3,0,0.7,0,1,0.1c3.4,0.5,6,3.4,6,6.9c0,2.4-1.2,4.5-3.1,5.8L97.8,17.8z M92,4.2C91.7,4.1,91.3,4,91,4h-3c-0.6,0-1,0.4-1,1v4
c0,0.6,0.4,1,1,1h3c0.3,0,0.7-0.1,1-0.2c0.3-0.1,0.7-0.3,0.9-0.5C93.6,8.8,94,7.9,94,7C94,5.7,93.2,4.6,92,4.2z M79.5,20h-1.1
c-0.6,0-1.2-0.4-1.4-1l-1.5-4h-6.1L68,19c-0.2,0.6-0.8,1-1.4,1h-1.1c-1,0-1.8-1-1.4-2l6.2-17c0.2-0.6,0.8-1,1.4-1h1.6
c0.6,0,1.2,0.4,1.4,1l6.2,17C81.3,19,80.5,20,79.5,20z M72.5,6.6L70.9,11h3.2L72.5,6.6z M58,14h-4v4.5c0,0.8-0.7,1.5-1.5,1.5h-1
c-0.8,0-1.5-0.7-1.5-1.5v-17C50,0.7,50.7,0,51.5,0H58c3.9,0,7,3.1,7,7S61.9,14,58,14z M61,7c0-1.3-0.8-2.4-2-2.8
C58.7,4.1,58.3,4,58,4h-3c-0.5,0-1,0.4-1,1v4c0,0.6,0.5,1,1,1h3c0.3,0,0.7-0.1,1-0.2c0.3-0.1,0.7-0.3,0.9-0.5C60.6,8.8,61,7.9,61,7z
 M118.4,14h1c0.5,0,0.9,0.3,1.2,0.7c0.2,0.3,0.4,0.6,0.8,0.8c0.5,0.3,1.4,0.5,2.1,0.5c1.5,0,2.8-0.9,2.8-2c0-0.7-0.5-1.3-1.2-1.6
c-0.8-0.4-1.1-1.3-0.7-2.1l0.4-0.9c0.4-0.7,1.2-1,1.8-0.6c0.6,0.3,1.2,0.7,1.6,1.2c1,1.1,1.7,2.5,1.7,4c0,3.3-2.9,6-6.5,6
c-2.8,0-5.5-1.7-6.4-4C116.7,15.1,117.4,14,118.4,14z"></path>
                        </svg>
                    @endif
                </a>

                <div class="mobile-header__search mobile-search">
                    <form class="mobile-search__body" action="{{ route('search') }}" method="GET">
                        <input type="text" name="q" class="mobile-search__input" placeholder="جستجو در محصولات...">
                        <button type="submit" class="mobile-search__button mobile-search__button--search">
                            <svg width="20" height="20">
                                <path d="M19.2,17.8c0,0-0.2,0.5-0.5,0.8c-0.4,0.4-0.9,0.6-0.9,0.6s-0.9,0.7-2.8-1.6c-1.1-1.4-2.2-2.8-3.1-3.9C10.9,14.5,9.5,15,8,15
c-3.9,0-7-3.1-7-7s3.1-7,7-7s7,3.1,7,7c0,1.5-0.5,2.9-1.3,4c1.1,0.8,2.5,2,4,3.1C20,16.8,19.2,17.8,19.2,17.8z M8,3C5.2,3,3,5.2,3,8
c0,2.8,2.2,5,5,5c2.8,0,5-2.2,5-5C13,5.2,10.8,3,8,3z" />
                            </svg>
                        </button>
                        <button type="button" class="mobile-search__button mobile-search__button--close">
                            <svg width="20" height="20">
                                <path d="M16.7,16.7L16.7,16.7c-0.4,0.4-1,0.4-1.4,0L10,11.4l-5.3,5.3c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L8.6,10L3.3,4.7
c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L10,8.6l5.3-5.3c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L11.4,10l5.3,5.3
C17.1,15.7,17.1,16.3,16.7,16.7z" />
                            </svg>
                        </button>
                        <div class="mobile-search__field"></div>
                    </form>
                </div>

                <div class="mobile-header__indicators">
                    <div class="mobile-indicator mobile-indicator--search d-md-none">
                        <button type="button" class="mobile-indicator__button">
                            <span class="mobile-indicator__icon">
                                <svg width="20" height="20">
                                    <path d="M19.2,17.8c0,0-0.2,0.5-0.5,0.8c-0.4,0.4-0.9,0.6-0.9,0.6s-0.9,0.7-2.8-1.6c-1.1-1.4-2.2-2.8-3.1-3.9C10.9,14.5,9.5,15,8,15
c-3.9,0-7-3.1-7-7s3.1-7,7-7s7,3.1,7,7c0,1.5-0.5,2.9-1.3,4c1.1,0.8,2.5,2,4,3.1C20,16.8,19.2,17.8,19.2,17.8z M8,3C5.2,3,3,5.2,3,8
c0,2.8,2.2,5,5,5c2.8,0,5-2.2,5-5C13,5.2,10.8,3,8,3z" />
                                </svg>
                            </span>
                        </button>
                    </div>
                    <div class="mobile-indicator d-none d-md-block">
                        @auth
                            <a href="{{ $shopActive ? route('shop.account.dashboard') : route('home') }}" class="mobile-indicator__button">
                        @else
                            <a href="{{ route('login') }}" class="mobile-indicator__button">
                        @endauth
                            <span class="mobile-indicator__icon">
                                <svg width="20" height="20">
                                    <path d="M20,20h-2c0-4.4-3.6-8-8-8s-8,3.6-8,8H0c0-4.2,2.6-7.8,6.3-9.3C4.9,9.6,4,7.9,4,6c0-3.3,2.7-6,6-6s6,2.7,6,6
c0,1.9-0.9,3.6-2.3,4.7C17.4,12.2,20,15.8,20,20z M14,6c0-2.2-1.8-4-4-4S6,3.8,6,6s1.8,4,4,4S14,8.2,14,6z" />
                                </svg>
                            </span>
                        </a>
                    </div>
                    {{-- سبد خرید فقط وقتی Shop فعال است — Aggregator سبد خرید خودش را ندارد --}}
                    @if($shopActive)
                    <div class="mobile-indicator">
                        <a href="{{ route('shop.cart.index') }}" class="mobile-indicator__button">
                            <span class="mobile-indicator__icon">
                                <svg width="20" height="20">
                                    <circle cx="7" cy="17" r="2" />
                                    <circle cx="15" cy="17" r="2" />
                                    <path d="M20,4.4V5l-1.8,6.3c-0.1,0.4-0.5,0.7-1,0.7H6.7c-0.4,0-0.8-0.3-1-0.7L3.3,3.9C3.1,3.3,2.6,3,2.1,3H0.4C0.2,3,0,2.8,0,2.6
V1.4C0,1.2,0.2,1,0.4,1h2.5c1,0,1.8,0.6,2.1,1.6L5.1,3l2.3,6.8c0,0.1,0.2,0.2,0.3,0.2h8.6c0.1,0,0.3-0.1,0.3-0.2l1.3-4.4
C17.9,5.2,17.7,5,17.5,5H9.4C9.2,5,9,4.8,9,4.6V3.4C9,3.2,9.2,3,9.4,3h9.2C19.4,3,20,3.6,20,4.4z" />
                                </svg>
                                <span class="mobile-indicator__counter js-cart-count">{{ $cartCount > 0 ? $cartCount : '' }}</span>
                            </span>
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</header>
{{-- site__mobile-header / end --}}

{{-- ═══════════════════════════════════════════════════════
     Desktop Header
═══════════════════════════════════════════════════════ --}}
<header class="site__header">
    <div class="header">
        <div class="header__megamenu-area megamenu-area"></div>
        <div class="header__topbar-classic-bg"></div>

        {{-- Topbar --}}
        <div class="header__topbar-classic">
            <div class="topbar topbar--classic">
                <div class="topbar__item-text"><a class="topbar__link" href="/about">درباره ما</a></div>
                <div class="topbar__item-text"><a class="topbar__link" href="/contact">تماس با ما</a></div>
                <div class="topbar__item-text"><a class="topbar__link" href="/blog">وبلاگ</a></div>
                <div class="topbar__item-spring"></div>
                @auth
                    <div class="topbar__item-text">
                        <a class="topbar__link" href="{{ $shopActive ? route('shop.account.dashboard') : route('home') }}">{{ auth()->user()->name }}</a>
                    </div>
                @else
                    <div class="topbar__item-text">
                        <a class="topbar__link" href="{{ route('login') }}">ورود</a>
                    </div>
                    <div class="topbar__item-text">
                        <a class="topbar__link" href="{{ route('register') }}">ثبت‌نام</a>
                    </div>
                @endauth
            </div>
        </div>

        {{-- Navbar (departments + main menu + phone) --}}
        <div class="header__navbar">
            {{--
                فاز ۰۸، بخش D — منبع لینک‌های دسته‌بندی منوی اصلی، با همان
                اولویت Shop-first-then-Aggregator-then-nothing که برای
                homepage به کار رفت (بدون این گارد، اگر Shop غیرفعال باشد
                همین بلوک با route('shop.index', ...) کل سایت را 500 می‌کند،
                نه فقط منو را خراب می‌کند — چون هدر روی هر صفحه است).
            --}}
            @if($shopActive || $aggregatorActive)
            <div class="header__navbar-departments">
                <div class="departments">
                    <button class="departments__button" type="button">
                        <span class="departments__button-icon">
                            <svg width="16px" height="12px">
                                <path d="M0,7L0,5L16,5L16,7L0,7ZM0,0L16,0L16,2L0,2L0,0ZM12,12L0,12L0,10L12,10L12,12Z" />
                            </svg>
                        </span>
                        <span class="departments__button-title">دسته‌بندی محصولات</span>
                        <span class="departments__button-arrow">
                            <svg width="9px" height="6px">
                                <path d="M0.2,0.4c0.4-0.4,1-0.5,1.4-0.1l2.9,3l2.9-3c0.4-0.4,1.1-0.4,1.4,0.1c0.3,0.4,0.3,0.9-0.1,1.3L4.5,6L0.3,1.6C-0.1,1.3-0.1,0.7,0.2,0.4z" />
                            </svg>
                        </span>
                    </button>
                    <div class="departments__menu">
                        <div class="departments__arrow"></div>
                        <div class="departments__body">
                            @if($shopActive)
                                {{-- TODO: admin panel UI needed here — دسته‌بندی‌های داینامیک --}}
                                @php
                                    $deptCategories = \App\Models\ProductCategory::whereNull('parent_id')
                                        ->with('children')->orderBy('order_column')->limit(12)->get();
                                @endphp
                                <ul class="departments__list">
                                    <li class="departments__list-padding" role="presentation"></li>
                                    @foreach($deptCategories as $cat)
                                        @if($cat->children->isNotEmpty())
                                            <li class="departments__item departments__item--has-submenu">
                                                <a href="{{ route('shop.index', ['category' => $cat->slug]) }}" class="departments__item-link">
                                                    {{ $cat->name }}
                                                    <span class="departments__item-arrow">
                                                        <svg width="7" height="11">
                                                            <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                        </svg>
                                                    </span>
                                                </a>
                                                <div class="departments__item-menu">
                                                    <div class="megamenu departments__megamenu departments__megamenu--size--sm">
                                                        <div class="row">
                                                            <div class="col-12">
                                                                <ul class="megamenu__links megamenu-links megamenu-links--root">
                                                                    @foreach($cat->children as $child)
                                                                        <li class="megamenu-links__item">
                                                                            <a class="megamenu-links__item-link" href="{{ route('shop.index', ['category' => $child->slug]) }}">{{ $child->name }}</a>
                                                                        </li>
                                                                    @endforeach
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                        @else
                                            <li class="departments__item">
                                                <a href="{{ route('shop.index', ['category' => $cat->slug]) }}" class="departments__item-link">{{ $cat->name }}</a>
                                            </li>
                                        @endif
                                    @endforeach
                                    <li class="departments__list-padding" role="presentation"></li>
                                </ul>
                            @else
                                {{-- Shop غیرفعال، Aggregator فعال — دسته‌بندی‌های سطح‌بالای همان ماژول
                                     (همان AggCategory::roots() که در سایدبار /products هم استفاده می‌شود) --}}
                                @php
                                    $aggDeptCategories = \Modules\Aggregator\Models\AggCategory::roots()->ordered()->limit(12)->get();
                                @endphp
                                <ul class="departments__list">
                                    <li class="departments__list-padding" role="presentation"></li>
                                    @foreach($aggDeptCategories as $cat)
                                        <li class="departments__item">
                                            <a href="{{ route('aggregator.products.category', $cat->slug) }}" class="departments__item-link">{{ $cat->name }}</a>
                                        </li>
                                    @endforeach
                                    <li class="departments__list-padding" role="presentation"></li>
                                </ul>
                            @endif
                            <div class="departments__menu-container"></div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Main Navigation Menu --}}
            <div class="header__navbar-menu">
                <div class="main-menu">
                    <ul class="main-menu__list">
                        @foreach($mainMenu as $item)
                            @php
                                $isActive  = request()->is(ltrim($item['url'] ?? '', '/') . '*');
                                $hasChildren = !empty($item['children']);
                            @endphp
                            <li class="main-menu__item{{ $hasChildren ? ' main-menu__item--submenu--menu main-menu__item--has-submenu' : '' }}{{ $isActive ? ' main-menu__item--active' : '' }}">
                                <a href="{{ $item['url'] ?? '#' }}" class="main-menu__link">
                                    {{ $item['label'] ?? '' }}
                                    @if($hasChildren)
                                        <svg width="7px" height="5px">
                                            <path d="M0.280,0.282 C0.645,-0.084 1.238,-0.077 1.596,0.297 L3.504,2.310 L5.413,0.297 C5.770,-0.077 6.363,-0.084 6.728,0.282 C7.080,0.634 7.088,1.203 6.746,1.565 L3.504,5.007 L0.262,1.565 C-0.080,1.203 -0.072,0.634 0.280,0.282 Z" />
                                        </svg>
                                    @endif
                                </a>
                                @if($hasChildren)
                                    <div class="main-menu__submenu">
                                        <ul class="menu">
                                            @foreach($item['children'] as $child)
                                                @php
                                                    $childActive   = request()->is(ltrim($child['url'] ?? '', '/') . '*');
                                                    $hasGrandchildren = !empty($child['children']);
                                                @endphp
                                                <li class="menu__item{{ $hasGrandchildren ? ' menu__item--has-submenu' : '' }}{{ $childActive ? ' menu__item--active' : '' }}">
                                                    <a href="{{ $child['url'] ?? '#' }}" class="menu__link">
                                                        {{ $child['label'] ?? '' }}
                                                        @if($hasGrandchildren)
                                                            <span class="menu__arrow">
                                                                <svg width="6px" height="9px">
                                                                    <path d="M0.3,7.4l3-2.9l-3-2.9c-0.4-0.3-0.4-0.9,0-1.3l0,0c0.4-0.3,0.9-0.4,1.3,0L6,4.5L1.6,8.7c-0.4,0.4-0.9,0.4-1.3,0l0,0C-0.1,8.4-0.1,7.8,0.3,7.4z" />
                                                                </svg>
                                                            </span>
                                                        @endif
                                                    </a>
                                                    @if($hasGrandchildren)
                                                        <div class="menu__submenu">
                                                            <ul class="menu">
                                                                @foreach($child['children'] as $grand)
                                                                    <li class="menu__item">
                                                                        <a href="{{ $grand['url'] ?? '#' }}" class="menu__link">{{ $grand['label'] ?? '' }}</a>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        </div>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="header__navbar-phone phone">
                @php $phone = \App\Services\SettingService::class; @endphp
                @php
                    try {
                        $phoneNumber = app(\App\Services\SettingService::class)->get('phone', '');
                    } catch (\Throwable $e) {
                        $phoneNumber = '';
                    }
                @endphp
                @if($phoneNumber)
                    <a href="tel:{{ $phoneNumber }}" class="phone__body">
                        <div class="phone__title">تماس:</div>
                        <div class="phone__number">{{ $phoneNumber }}</div>
                    </a>
                @endif
            </div>
        </div>

        {{-- Logo --}}
        <div class="header__logo">
            <a href="{{ route('home') }}" class="logo">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ config('app.name') }}" style="max-height:40px;">
                @else
                    <div class="logo__slogan">{{ config('app.name') }}</div>
                    <div class="logo__image">
                        <svg width="168" height="26">
                            <path class="logo__part-primary" d="M50,26h-5c-1.1,0-2-0.9-2-2V2c0-1.1,0.9-2,2-2h5c6.6,0,12,5.4,12,12v2C62,20.6,56.6,26,50,26z M57,12
c0-3.9-3.1-7-7-7h-0.8C48.5,5,48,5.5,48,6.2v13.6c0,0.7,0.5,1.2,1.2,1.2H50c3.9,0,7-3.1,7-7V12z M38.5,26h-13h-2
c-0.8,0-1.5-0.7-1.5-1.5v-2v-9v-2v-8v-2C22,0.7,22.7,0,23.5,0h2h13C39.3,0,40,0.7,40,1.5v2C40,4.3,39.3,5,38.5,5H27v5h9.5
c0.8,0,1.5,0.7,1.5,1.5v2c0,0.8-0.7,1.5-1.5,1.5H27v6h11.5c0.8,0,1.5,0.7,1.5,1.5v2C40,25.3,39.3,26,38.5,26z M18.8,23.8
c0.6,1-0.1,2.3-1.3,2.3h-2.3c-0.5,0-1-0.3-1.3-0.8L9.7,18H5v6.5C5,25.3,4.3,26,3.5,26h-2C0.7,26,0,25.3,0,24.5v-23
C0,0.7,0.7,0,1.5,0H10c5,0,9,4,9,9c0,3.2-1.7,6.1-4.3,7.7L18.8,23.8z M10,5H6C5.5,5,5,5.4,5,6v6c0,0.6,0.4,1,1,1h4c2.2,0,4-1.8,4-4
S12.2,5,10,5z"></path>
                            <path class="logo__part-secondary" d="M166.5,8h-2.3c-0.6,0-1.1-0.4-1.4-1c-0.5-1.2-2-2-3.8-2c-2.2,0-4,1.3-4,3c0,0.9,0.6,1.8,1.5,2.3
c0.2,0.1,0.5,0.3,0.7,0.4c0.9,0.3,1.2,1.3,0.7,2.1l-1,1.7c-0.4,0.7-1.2,0.9-1.9,0.6c-1.2-0.5-2.3-1.3-3.1-2.2c-1.2-1.4-2-3.1-2-5
c0-4.4,4-8,9-8c4.3,0,8,2.6,8.9,6.2C168.2,7.1,167.4,8,166.5,8z M151.5,18h2.3c0.6,0,1.1,0.4,1.4,1c0.5,1.2,2,2,3.8,2
c2.2,0,4-1.3,4-3c0-0.9-0.6-1.8-1.5-2.3c-0.2-0.1-0.5-0.3-0.7-0.4c-0.9-0.3-1.2-1.3-0.7-2.1l1-1.7c0.4-0.6,1.2-0.9,1.9-0.6
c1.2,0.5,2.3,1.3,3.1,2.2c1.2,1.4,2,3.1,2,5c0,4.4-4,8-9,8c-4.3,0-8-2.6-8.9-6.2C149.8,18.9,150.6,18,151.5,18z M146.5,5H140v19.5
c0,0.8-0.7,1.5-1.5,1.5h-2c-0.8,0-1.5-0.7-1.5-1.5V5h-6.5c-0.8,0-1.5-0.7-1.5-1.5v-2c0-0.8,0.7-1.5,1.5-1.5h18
c0.8,0,1.5,0.7,1.5,1.5v2C148,4.3,147.3,5,146.5,5z M125.8,23.8c0.6,1-0.2,2.3-1.3,2.3h-2.3c-0.5,0-1-0.3-1.3-0.8l-4.2-7.3H112v6.5
c0,0.8-0.7,1.5-1.5,1.5h-2c-0.8,0-1.5-0.7-1.5-1.5v-23c0-0.8,0.7-1.5,1.5-1.5h8.5c5,0,9,4,9,9c0,3.2-1.7,6.1-4.3,7.7L125.8,23.8z
 M117,5h-4c-0.5,0-1,0.4-1,1v6c0,0.6,0.4,1,1,1h4c2.2,0,4-1.8,4-4S119.2,5,117,5z M103.8,26h-2.3c-0.7,0-1.4-0.4-1.6-1.1l-2.4-6.7
c0-0.1-0.1-0.1-0.2-0.1h-7.5c-0.1,0-0.2,0.1-0.2,0.1l-2.4,6.7c-0.2,0.7-0.9,1.1-1.6,1.1h-2.3c-0.8,0-1.4-0.8-1.1-1.6l8.3-23.3
C90.7,0.4,91.3,0,92,0H95c0.7,0,1.4,0.4,1.6,1.1l8.3,23.3C105.2,25.2,104.6,26,103.8,26z M95.5,12.7l-1.8-4.9
c-0.1-0.2-0.3-0.2-0.4,0l-1.8,4.9c0,0.1,0.1,0.3,0.2,0.3h3.5C95.4,13,95.5,12.9,95.5,12.7z M83.9,10.2c0,0.2-0.1,0.4-0.1,0.6
c0,0.2-0.1,0.4-0.1,0.6c-0.1,0.5-0.3,1.1-0.6,1.6c-0.1,0.1-0.1,0.3-0.2,0.4c-0.1,0.1-0.1,0.2-0.2,0.4c-0.2,0.4-0.5,0.7-0.8,1.1
c-0.1,0.1-0.2,0.2-0.3,0.3c-0.1,0.1-0.2,0.2-0.3,0.3c-0.5,0.5-1.1,0.9-1.7,1.3c-1.4,0.8-3,1.3-4.7,1.3h-5v6.5c0,0.8-0.7,1.5-1.5,1.5
h-2c-0.8,0-1.5-0.7-1.5-1.5v-23C65,0.7,65.7,0,66.5,0H75c1.7,0,3.3,0.5,4.7,1.3c0.6,0.4,1.2,0.8,1.7,1.3c0.1,0.1,0.2,0.2,0.3,0.3
c0.1,0.1,0.2,0.2,0.3,0.3c0.3,0.3,0.5,0.7,0.8,1.1c0.1,0.1,0.1,0.2,0.2,0.3C83,4.8,83.1,5,83.1,5.1c0.2,0.5,0.4,1,0.6,1.6
c0,0.2,0.1,0.4,0.1,0.6c0,0.2,0.1,0.4,0.1,0.6C83.9,8,84,8.2,84,8.4c0,0.2,0,0.4,0,0.6s0,0.4,0,0.6C84,9.8,83.9,10,83.9,10.2z M75,5
h-4c-0.6,0-1,0.4-1,1v6c0,0.6,0.4,1,1,1h4c2.2,0,4-1.8,4-4S77.2,5,75,5z"></path>
                        </svg>
                    </div>
                @endif
            </a>
        </div>

        {{-- Search Bar --}}
        <div class="header__search">
            <div class="search">
                <form action="{{ route('search') }}" method="GET" class="search__body">
                    <div class="search__shadow"></div>
                    <input class="search__input" type="text" name="q" placeholder="جستجو در محصولات..." value="{{ request('q') }}">
                    <button class="search__button search__button--end" type="submit">
                        <span class="search__button-icon">
                            <svg width="20" height="20">
                                <path d="M19.2,17.8c0,0-0.2,0.5-0.5,0.8c-0.4,0.4-0.9,0.6-0.9,0.6s-0.9,0.7-2.8-1.6c-1.1-1.4-2.2-2.8-3.1-3.9C10.9,14.5,9.5,15,8,15
c-3.9,0-7-3.1-7-7s3.1-7,7-7s7,3.1,7,7c0,1.5-0.5,2.9-1.3,4c1.1,0.8,2.5,2,4,3.1C20,16.8,19.2,17.8,19.2,17.8z M8,3C5.2,3,3,5.2,3,8
c0,2.8,2.2,5,5,5c2.8,0,5-2.2,5-5C13,5.2,10.8,3,8,3z" />
                            </svg>
                        </span>
                    </button>
                    <div class="search__box"></div>
                    <div class="search__decor">
                        <div class="search__decor-start"></div>
                        <div class="search__decor-end"></div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Header Indicators (account + cart) --}}
        <div class="header__indicators">
            {{-- Account --}}
            <div class="indicator indicator--trigger--click">
                @auth
                    <a href="{{ $shopActive ? route('shop.account.dashboard') : route('home') }}" class="indicator__button">
                @else
                    <a href="{{ route('login') }}" class="indicator__button">
                @endauth
                    <span class="indicator__icon">
                        <svg width="32" height="32">
                            <path d="M16,18C9.4,18,4,23.4,4,30H2c0-6.2,4-11.5,9.6-13.3C9.4,15.3,8,12.8,8,10c0-4.4,3.6-8,8-8s8,3.6,8,8c0,2.8-1.5,5.3-3.6,6.7
C26,18.5,30,23.8,30,30h-2C28,23.4,22.6,18,16,18z M22,10c0-3.3-2.7-6-6-6s-6,2.7-6,6s2.7,6,6,6S22,13.3,22,10z" />
                        </svg>
                    </span>
                    @auth
                        <span class="indicator__title">سلام، {{ auth()->user()->name }}</span>
                    @else
                        <span class="indicator__title">ورود به حساب</span>
                    @endauth
                    <span class="indicator__value">حساب کاربری</span>
                </a>
                <div class="indicator__content">
                    <div class="account-menu">
                        @auth
                            <a href="{{ $shopActive ? route('shop.account.dashboard') : route('home') }}" class="account-menu__user">
                                <div class="account-menu__user-avatar">
                                    <img src="{{ auth()->user()->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode(auth()->user()->name) }}"
                                         alt="{{ auth()->user()->name }}">
                                </div>
                                <div class="account-menu__user-info">
                                    <div class="account-menu__user-name">{{ auth()->user()->display_name ?? auth()->user()->name }}</div>
                                    <div class="account-menu__user-email">{{ auth()->user()->email }}</div>
                                </div>
                            </a>
                            <div class="account-menu__divider"></div>
                            <ul class="account-menu__links">
                                {{-- داشبورد/پروفایل/آدرس‌ها صفحات خود Shop هستند — بدون Shop معنی ندارند --}}
                                @if($shopActive)
                                    <li><a href="{{ route('shop.account.dashboard') }}">داشبورد</a></li>
                                    <li><a href="{{ route('shop.account.profile') }}">ویرایش پروفایل</a></li>
                                    <li><a href="{{ route('shop.account.addresses') }}">آدرس‌های من</a></li>
                                @endif
                                @if(Route::has('aggregator.sites.index'))
                                    <li><a href="{{ route('aggregator.sites.index') }}">پنل فروشنده (تجمیع‌کننده)</a></li>
                                @endif
                                @if(auth()->user()->hasRole('admin'))
                                    <li><a href="{{ route('admin.dashboard') }}">پنل مدیریت</a></li>
                                @endif
                            </ul>
                            <div class="account-menu__divider"></div>
                            <ul class="account-menu__links">
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" id="header-logout-form">
                                        @csrf
                                        <a href="{{ route('logout') }}"
                                           onclick="event.preventDefault(); document.getElementById('header-logout-form').submit();">
                                            خروج از حساب
                                        </a>
                                    </form>
                                </li>
                            </ul>
                        @else
                            <form class="account-menu__form" method="POST" action="{{ route('login') }}">
                                @csrf
                                <div class="account-menu__form-title">ورود به حساب کاربری</div>
                                <div class="form-group">
                                    <label for="header-signin-email" class="sr-only">ایمیل</label>
                                    <input id="header-signin-email" type="email" name="email"
                                           class="form-control form-control-sm"
                                           placeholder="ایمیل" value="{{ old('email') }}" required>
                                </div>
                                <div class="form-group">
                                    <label for="header-signin-password" class="sr-only">رمز عبور</label>
                                    <div class="account-menu__form-forgot">
                                        <input id="header-signin-password" type="password" name="password"
                                               class="form-control form-control-sm"
                                               placeholder="رمز عبور" required>
                                        <a href="{{ route('password.request') }}" class="account-menu__form-forgot-link">فراموشی رمز؟</a>
                                    </div>
                                </div>
                                <div class="form-group account-menu__form-button">
                                    <button type="submit" class="btn btn-primary btn-sm">ورود</button>
                                </div>
                                <div class="account-menu__form-link">
                                    <a href="{{ route('register') }}">ایجاد حساب کاربری</a>
                                </div>
                            </form>
                        @endauth
                    </div>
                </div>
            </div>

            {{-- Cart Dropcart — فقط وقتی Shop فعال است؛ Aggregator سبد خرید خودش را
                 ندارد (به سایت فروشندگان لینک می‌دهد، نه یک سبد داخلی) --}}
            @if($shopActive)
            <div class="indicator indicator--trigger--click">
                <a href="{{ route('shop.cart.index') }}" class="indicator__button">
                    <span class="indicator__icon">
                        <svg width="32" height="32">
                            <circle cx="10.5" cy="27.5" r="2.5" />
                            <circle cx="23.5" cy="27.5" r="2.5" />
                            <path d="M26.4,21H11.2C10,21,9,20.2,8.8,19.1L5.4,4.8C5.3,4.3,4.9,4,4.4,4H1C0.4,4,0,3.6,0,3s0.4-1,1-1h3.4C5.8,2,7,3,7.3,4.3
l3.4,14.3c0.1,0.2,0.3,0.4,0.5,0.4h15.2c0.2,0,0.4-0.1,0.5-0.4l3.1-10c0.1-0.2,0-0.4-0.1-0.4C29.8,8.1,29.7,8,29.5,8H14
c-0.6,0-1-0.4-1-1s0.4-1,1-1h15.5c0.8,0,1.5,0.4,2,1c0.5,0.6,0.6,1.5,0.4,2.2l-3.1,10C28.5,20.3,27.5,21,26.4,21z" />
                        </svg>
                        <span class="indicator__counter js-cart-count">{{ $cartCount > 0 ? $cartCount : '' }}</span>
                    </span>
                    <span class="indicator__title">سبد خرید</span>
                    <span class="indicator__value js-cart-subtotal">{{ $cartCount > 0 ? number_format($miniTotal) . ' تومان' : 'خالی' }}</span>
                </a>
                <div class="indicator__content">
                    <div class="dropcart" id="dropcart-container">
                        @if($miniItems->isEmpty())
                            <div class="dropcart__empty" style="padding:20px;text-align:center;color:#888;">سبد خرید خالی است</div>
                            <div class="dropcart__actions">
                                <a href="{{ route('shop.cart.index') }}" class="btn btn-secondary btn-sm">مشاهده سبد</a>
                            </div>
                        @else
                            <ul class="dropcart__list">
                                @foreach($miniItems as $i => $item)
                                    @if($i > 0)<li class="dropcart__divider" role="presentation"></li>@endif
                                    <li class="dropcart__item">
                                        <div class="dropcart__item-image image image--type--product">
                                            <a class="image__body" href="{{ route('shop.show', $item->product->slug) }}">
                                                @if($item->product->main_image_url)
                                                    <img class="image__tag" src="{{ $item->product->main_image_url }}" alt="{{ $item->product->title }}">
                                                @else
                                                    <div style="width:70px;height:70px;background:#f5f5f5;border-radius:4px;"></div>
                                                @endif
                                            </a>
                                        </div>
                                        <div class="dropcart__item-info">
                                            <div class="dropcart__item-name">
                                                <a href="{{ route('shop.show', $item->product->slug) }}">{{ $item->product->title }}</a>
                                            </div>
                                            <div class="dropcart__item-meta">
                                                <div class="dropcart__item-quantity">{{ $item->quantity }}</div>
                                                <div class="dropcart__item-price">{{ number_format($item->line_total) }} تومان</div>
                                            </div>
                                        </div>
                                        <button type="button" class="dropcart__item-remove js-dropcart-remove" data-item-id="{{ $item->id }}">
                                            <svg width="10" height="10"><path d="M8.8,8.8L8.8,8.8c-0.4,0.4-1,0.4-1.4,0L5,6.4L2.6,8.8c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L3.6,5L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L5,3.6l2.4-2.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L6.4,5l2.4,2.4C9.2,7.8,9.2,8.4,8.8,8.8z"/></svg>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="dropcart__totals">
                                <table>
                                    <tr><th>جمع کل</th><td>{{ number_format($miniTotal) }} تومان</td></tr>
                                </table>
                            </div>
                            <div class="dropcart__actions">
                                <a href="{{ route('shop.cart.index') }}" class="btn btn-secondary">مشاهده سبد</a>
                                <a href="{{ route('shop.checkout.address') }}" class="btn btn-primary">تسویه‌حساب</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</header>
{{-- site__header / end --}}
