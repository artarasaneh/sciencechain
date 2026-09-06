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
                        <img src="{{ $logoUrl }}" alt="{{ site_name() }}" style="max-height:30px;">
                    @else
                        <span style="font-size:18px;font-weight:700;color:#1a1a2e;white-space:nowrap;">{{ site_name() }}</span>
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
                <div class="topbar__item-text"><a class="topbar__link" href="/about-us-1">درباره ما</a></div>
                <div class="topbar__item-text"><a class="topbar__link" href="/contact">تماس با ما</a></div>
                <div class="topbar__item-text"><a class="topbar__link" href="/blog">وبلاگ</a></div>
                @if($shopActive)
                    <div class="topbar__item-text"><a class="topbar__link" href="{{ route('shop.compare.index') }}">مقایسه محصولات</a></div>
                    <div class="topbar__item-text"><a class="topbar__link" href="{{ route('shop.track-order.show') }}">پیگیری سفارش</a></div>
                @endif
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
                    <img src="{{ $logoUrl }}" alt="{{ site_name() }}" style="max-height:40px;">
                @else
                    <span style="font-size:26px;font-weight:700;color:#1a1a2e;white-space:nowrap;">{{ site_name() }}</span>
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
