@php
    $bsAccountLinks = [
        'shop.account.dashboard' => ['پیشخوان', route('shop.account.dashboard'), 'fa-gauge'],
        'shop.orders.index'      => ['سفارش‌های من', route('shop.orders.index'), 'fa-box'],
        'shop.account.addresses' => ['آدرس‌های من', route('shop.account.addresses'), 'fa-location-dot'],
        'shop.account.wishlist'  => ['لیست علاقه‌مندی‌ها', route('shop.account.wishlist'), 'fa-heart'],
        'shop.compare.index'     => ['مقایسه محصولات', route('shop.compare.index'), 'fa-code-compare'],
        'shop.account.reviews'   => ['نظرات من', route('shop.account.reviews'), 'fa-star'],
        'shop.account.returns'   => ['درخواست‌های مرجوعی', route('shop.account.returns'), 'fa-rotate-left'],
        'shop.account.wallet'    => ['کیف پول', route('shop.account.wallet'), 'fa-wallet'],
        'shop.account.points'    => ['امتیاز وفاداری', route('shop.account.points'), 'fa-medal'],
        'shop.account.profile'   => ['ویرایش پروفایل', route('shop.account.profile'), 'fa-user-pen'],
    ];
    // پیوندهای ماژول‌ها (مثل «دوره‌های من» ماژول آموزش) — App\Support\AccountMenu
    $bsAccountLinks = \App\Support\AccountMenu::merge($bsAccountLinks);
@endphp
{{-- اطلاعات کاربر (هدف «اطلاعات کاربر» در پنل Customizer) --}}
<div class="bs-account-userinfo card border-0 shadow-sm mb-3">
    <div class="card-body d-flex align-items-center gap-3 py-3">
        <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width:44px;height:44px;">{{ mb_substr((string) auth()->user()?->name, 0, 1) }}</span>
        <div class="min-w-0">
            <div class="fw-semibold text-truncate">{{ auth()->user()?->name }}</div>
            <div class="small bs-muted text-truncate">{{ auth()->user()?->email }}</div>
        </div>
    </div>
</div>
<div class="list-group bs-account-menu">
    @foreach($bsAccountLinks as $routeName => [$label, $url, $icon])
        <a href="{{ $url }}" class="list-group-item list-group-item-action {{ request()->routeIs($routeName) ? 'active' : '' }}"><i class="fa-solid {{ $icon }} bs-account-icon me-2"></i>{{ $label }}</a>
    @endforeach
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="list-group-item list-group-item-action text-danger"><i class="fa-solid fa-right-from-bracket bs-account-icon me-2"></i>خروج از حساب</button>
    </form>
</div>
@include('frontend.partials._admin_edit_pencils_account')
