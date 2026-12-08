<div class="col-12 col-lg-3 d-flex">
    <div class="account-nav flex-grow-1">
        <h4 class="account-nav__title">{{ auth()->user()->name }}</h4>
        <ul class="account-nav__list">
            @php
            $links = [
                ['route' => 'shop.account.dashboard',  'label' => 'داشبورد'],
                ['route' => 'shop.orders.index',        'label' => 'سفارشات'],
                ['route' => 'shop.account.wishlist',    'label' => 'علاقه‌مندی‌ها'],
                ['route' => 'shop.account.addresses',   'label' => 'آدرس‌ها'],
                ['route' => 'shop.account.reviews',     'label' => 'نظرات'],
                ['route' => 'shop.account.returns',     'label' => 'مرجوعی‌ها'],
                ['route' => 'shop.account.wallet',      'label' => 'کیف پول'],
                ['route' => 'shop.account.points',      'label' => 'امتیازات'],
                ['route' => 'shop.account.profile',     'label' => 'پروفایل'],
            ];
            // پیوندهای ماژول‌ها (مثل «دوره‌های من» ماژول آموزش) — App\Support\AccountMenu
            $links = collect(\App\Support\AccountMenu::merge(collect($links)->mapWithKeys(fn ($l) => [$l['route'] => [$l['label'], route($l['route']), '']])->all()))
                ->map(fn ($l, $route) => ['route' => $route, 'label' => $l[0], 'url' => $l[1]])->values()->all();
            @endphp

            @foreach($links as $link)
            <li class="account-nav__item {{ request()->routeIs($link['route']) ? 'account-nav__item--active' : '' }}">
                <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            </li>
            @endforeach

            <li class="account-nav__divider" role="presentation"></li>
            <li class="account-nav__item">
                <form method="POST" action="{{ route('logout') }}" id="account-nav-logout-form">
                    @csrf
                </form>
                <a href="{{ route('logout') }}"
                   onclick="event.preventDefault(); document.getElementById('account-nav-logout-form').submit();">
                    خروج
                </a>
            </li>
        </ul>
    </div>
</div>
