@php
    $bsAccountLinks = [
        'shop.account.dashboard' => ['پیشخوان', route('shop.account.dashboard')],
        'shop.orders.index'      => ['سفارش‌های من', route('shop.orders.index')],
        'shop.account.addresses' => ['آدرس‌های من', route('shop.account.addresses')],
        'shop.account.wishlist'  => ['لیست علاقه‌مندی‌ها', route('shop.account.wishlist')],
        'shop.compare.index'     => ['مقایسه محصولات', route('shop.compare.index')],
        'shop.account.reviews'   => ['نظرات من', route('shop.account.reviews')],
        'shop.account.returns'   => ['درخواست‌های مرجوعی', route('shop.account.returns')],
        'shop.account.wallet'    => ['کیف پول', route('shop.account.wallet')],
        'shop.account.points'    => ['امتیاز وفاداری', route('shop.account.points')],
        'shop.account.profile'   => ['ویرایش پروفایل', route('shop.account.profile')],
    ];
@endphp
<div class="list-group">
    @foreach($bsAccountLinks as $routeName => [$label, $url])
        <a href="{{ $url }}" class="list-group-item list-group-item-action {{ request()->routeIs($routeName) ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="list-group-item list-group-item-action text-danger">خروج از حساب</button>
    </form>
</div>
