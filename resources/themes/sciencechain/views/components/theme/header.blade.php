{{-- سربرگ قالب ساینس‌چین (فرزند bootstrap-classic) — همان چیدمان سایت قبلی (Rocket LMS):
     نوار بالا (جستجو، سبد خرید، ورود/ثبت نام) + نوار اصلی (لوگو، «دسته بندی ها»، منو، دکمه‌ی شروع یادگیری).
     جای components/theme/header قالب پایه را می‌گیرد، پس تنظیمات «سربرگ» کاستومایزر (نوارها، الگوی آرت‌منتور،
     چسبان دلخواه) روی این سایت اثری ندارند. منو = «منوها ‹ منوی اصلی سایت» (main_menu)؛ اگر خالی بود، چهار پیوند
     سایت قبلی. فهرست «دسته بندی ها» از دسته‌های فعال دوره (ماژول Academy) ساخته می‌شود. راهنما: docs/site/theme/README.md --}}
@php
    use Illuminate\Support\Facades\Route;

    $scShop = module_active('shop');
    $scCartCount = 0;
    if ($scShop) {
        try {
            $scCartCount = app(\Modules\Shop\Services\CartService::class)->count();
        } catch (\Throwable $e) {
            $scCartCount = 0;
        }
    }
    $scCartUrl = $scShop && Route::has('shop.cart.index') ? route('shop.cart.index') : null;

    $scAcademy = module_active('academy') && Route::has('academy.catalog');
    $scCatalogUrl = $scAcademy ? route('academy.catalog') : url('/');

    try {
        $scMenu = app(\App\Services\MenuService::class)->getByLocation('main_menu');
    } catch (\Throwable $e) {
        $scMenu = [];
    }
    if (empty($scMenu)) {
        $scMenu = [
            ['label' => 'خانه', 'url' => url('/')],
            ['label' => 'دوره ها', 'url' => $scCatalogUrl],
            ['label' => 'مدرسان', 'url' => url('/') . '#instructors'],
            ['label' => 'مقالات', 'url' => Route::has('blog.index') ? route('blog.index') : url('/blog')],
        ];
    }

    // «دسته بندی ها»: دسته‌های ریشه‌ی فعال دوره با زیردسته‌های فعالشان
    $scCats = collect();
    if ($scAcademy && Route::has('academy.category')) {
        try {
            $scCats = \Modules\Academy\Models\CourseCategory::query()->active()->whereNull('parent_id')
                ->with(['children' => fn ($q) => $q->active()->orderBy('order_column')->orderBy('id')])
                ->orderBy('order_column')->orderBy('id')->get();
        } catch (\Throwable $e) {
            $scCats = collect();
        }
    }

    $scLogo = \App\Support\HeaderLogo::url() ?: theme_asset('img/logo.webp');
    $scSearchUrl = $scAcademy ? $scCatalogUrl : route('search');
    $scSearchKey = $scAcademy ? 'search' : 'q';
    $scUser = auth()->user();
    $scStartUrl = $scUser
        ? (Route::has('academy.account.courses') ? route('academy.account.courses') : url('/'))
        : route('login');
    $scCatImg = fn ($cat) => $cat->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($cat->image) : null;
@endphp
<link rel="stylesheet" href="{{ theme_asset('css/sciencechain.css') }}">
@include('frontend.partials._header_extra_banner')
@stack('bsTitleBarTop')

<div class="sc-topbar">
    <div class="container sc-topbar-inner">
        <form action="{{ $scSearchUrl }}" method="GET" class="sc-topbar-search" role="search">
            <input type="search" name="{{ $scSearchKey }}" value="{{ request($scSearchKey) }}" placeholder="جستجو..." aria-label="جستجو" maxlength="100">
            <button type="submit" aria-label="جستجو"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
        </form>
        <div class="sc-topbar-actions">
            @if($scCartUrl)
                <a href="{{ $scCartUrl }}" class="sc-topbar-cart" aria-label="سبد خرید">
                    <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                    <span data-bs-cart-count class="sc-cart-badge" @if($scCartCount <= 0) style="display:none" @endif>{{ $scCartCount }}</span>
                </a>
            @endif
            <span class="sc-topbar-sep" aria-hidden="true"></span>
            @if($scUser)
                <div class="dropdown">
                    <button class="sc-topbar-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-regular fa-circle-user" aria-hidden="true"></i>
                        <span>{{ \Illuminate\Support\Str::limit($scUser->name ?: 'حساب کاربری', 24) }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @if(Route::has('academy.account.courses'))
                            <li><a class="dropdown-item" href="{{ route('academy.account.courses') }}">دوره‌های من</a></li>
                        @endif
                        @if($scShop && Route::has('shop.account.dashboard'))
                            <li><a class="dropdown-item" href="{{ route('shop.account.dashboard') }}">حساب کاربری</a></li>
                        @endif
                        @if(method_exists($scUser, 'hasAnyRole') && $scUser->hasAnyRole(['admin', 'super-admin']) && Route::has('admin.dashboard'))
                            <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">پنل مدیریت</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">خروج</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('login') }}" class="sc-topbar-link">ورود</a>
                @if(Route::has('register'))
                    <a href="{{ route('register') }}" class="sc-topbar-link">ثبت نام</a>
                @endif
            @endif
        </div>
    </div>
</div>

<header class="sc-navbar" id="scNavbar">
    <div class="container sc-navbar-inner">
        <button class="sc-burger d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#scMobileMenu" aria-controls="scMobileMenu" aria-label="باز کردن منو">
            <span></span><span></span><span></span>
        </button>

        <a href="{{ url('/') }}" class="sc-brand">
            <img src="{{ $scLogo }}" alt="{{ bs_site_title() }}" width="173" height="40">
        </a>

        @if($scCats->isNotEmpty())
            <div class="dropdown sc-cats d-none d-lg-block">
                <button class="sc-cats-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i>
                    <span>دسته بندی ها</span>
                </button>
                <ul class="dropdown-menu sc-cats-menu">
                    @foreach($scCats as $scCat)
                        <li class="{{ $scCat->children->isNotEmpty() ? 'sc-cats-has-sub' : '' }}">
                            <a class="dropdown-item" href="{{ route('academy.category', $scCat->slug) }}">
                                @if($scCatImg($scCat))
                                    <img src="{{ $scCatImg($scCat) }}" alt="" width="24" height="24" loading="lazy">
                                @else
                                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                @endif
                                <span>{{ $scCat->name }}</span>
                            </a>
                            @if($scCat->children->isNotEmpty())
                                <ul class="sc-cats-sub">
                                    @foreach($scCat->children as $scSub)
                                        <li><a class="dropdown-item" href="{{ route('academy.category', $scSub->slug) }}">{{ $scSub->name }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <nav class="sc-menu d-none d-lg-block" aria-label="منوی اصلی">
            <ul>
                @foreach($scMenu as $scItem)
                    @php
                        $scItemUrl = (string) ($scItem['url'] ?? '#');
                        // پیوند لنگری (مثل /#instructors) «صفحه‌ی جاری» نیست، وگرنه در صفحه‌ی اول کنار «خانه» سبز می‌شود
                        $scIsCurrent = ! str_contains($scItemUrl, '#') && bs_menu_is_current($scItemUrl);
                    @endphp
                    @if(!empty($scItem['children']))
                        <li class="dropdown">
                            <a href="{{ $scItemUrl }}"{!! bs_menu_link_attrs($scItem, 'dropdown-toggle') !!} role="button" data-bs-toggle="dropdown" aria-expanded="false">{!! bs_menu_label_html($scItem) !!}</a>
                            <ul class="dropdown-menu">
                                @foreach($scItem['children'] as $scChild)
                                    {!! bs_bar_menu_child_html(is_array($scChild) ? $scChild : []) !!}
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li><a href="{{ $scItemUrl }}"{!! bs_menu_link_attrs($scItem, $scIsCurrent ? 'active' : '') !!}@if($scIsCurrent) aria-current="page"@endif>{!! bs_menu_label_html($scItem) !!}</a></li>
                    @endif
                @endforeach
            </ul>
        </nav>

        <a href="{{ $scStartUrl }}" class="sc-start">شروع یادگیری</a>
    </div>
</header>

<div class="offcanvas offcanvas-start sc-offcanvas" tabindex="-1" id="scMobileMenu" aria-labelledby="scMobileMenuLabel">
    <div class="offcanvas-header">
        <a href="{{ url('/') }}" class="sc-brand" id="scMobileMenuLabel">
            <img src="{{ $scLogo }}" alt="{{ bs_site_title() }}" width="173" height="40">
        </a>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="بستن"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="sc-mm-list">
            @foreach($scMenu as $scItem)
                <li>
                    <a href="{{ $scItem['url'] ?? '#' }}"{!! bs_menu_link_attrs($scItem) !!}>{!! bs_menu_label_html($scItem) !!}</a>
                    @if(!empty($scItem['children']))
                        <ul>
                            @foreach($scItem['children'] as $scChild)
                                @if(is_array($scChild))
                                    <li><a href="{{ $scChild['url'] ?? '#' }}"{!! bs_menu_link_attrs($scChild) !!}>{!! bs_menu_label_html($scChild) !!}</a></li>
                                @endif
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
        @if($scCats->isNotEmpty())
            <div class="sc-mm-title">دسته بندی ها</div>
            <ul class="sc-mm-list sc-mm-cats">
                @foreach($scCats as $scCat)
                    <li>
                        <a href="{{ route('academy.category', $scCat->slug) }}">{{ $scCat->name }}</a>
                        @if($scCat->children->isNotEmpty())
                            <ul>
                                @foreach($scCat->children as $scSub)
                                    <li><a href="{{ route('academy.category', $scSub->slug) }}">{{ $scSub->name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        <a href="{{ $scStartUrl }}" class="sc-btn sc-btn-primary w-100 mt-3">شروع یادگیری</a>
    </div>
</div>
