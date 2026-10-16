{{-- «سربرگ ‹ سربرگ (موبایل)» — منوی کشویی موبایل (#bsMobileMenu)، بخش بالایی (فرم جستجو + حساب کاربری). متغیرهای $bsMm* از بلوک php
     همون‌جا در components/theme/header.blade.php (مقدارها از App\Support\HeaderMobile)؛ فرم جستجو با تأخیر رندر App\Support\HeaderSearchForm (بخش دیگه).
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-mobile.blade.php --}}
        <div class="bs-mm-above mb-3">
            {{-- «فرم جستجوی سربرگ» — فرم مخفی (داخل بوم خاموش)؛ با تأخیر رندر در template (App\Support\HeaderSearchForm) --}}
            @php $bsHsDefer = \App\Support\HeaderSearchForm::delayEnabled(); @endphp
            @if($bsHsDefer)<template class="bs-hs-tpl">@endif
            <form action="{{ route('search') }}" method="GET" class="d-flex mb-3 bs-mm-search" role="search" @if(! $bsMmSearch) style="display:none !important" @endif>
                <input type="search" name="q" class="form-control" placeholder="جستجو...">
                {{-- «آیکون جستجو» (کاشی GSE mobile_above_search_icon_style — ۲۰۲۶-۱۰-۰۷) --}}
                <button type="submit" class="btn btn-outline-secondary flex-shrink-0 ms-2 bs-mm-search-icon" aria-label="جستجو"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
            @if($bsHsDefer)</template>@endif
            <div class="bs-mm-account" @if(! $bsMmAccount) style="display:none" @endif>
                @auth
                    {{-- 🐛 بدون ماژول فروشگاه صفحه‌ی حساب نیست ⇒ قبلاً دکمه با href="#" (بی‌اثر)؛ حالا مثل منوی دسکتاپ
                         (components/theme/header.blade.php) فقط وقتی صفحه‌ی حساب واقعاً وجود داره (۲۰۲۶-۱۰-۱۶) --}}
                    @if($shopActive && \Illuminate\Support\Facades\Route::has('shop.account.dashboard'))
                        <a href="{{ route('shop.account.dashboard') }}" class="btn btn-outline-secondary w-100 mb-2"><i class="fa-regular fa-user bs-mm-account-icon"></i> حساب کاربری</a>
                    @endif
                    {{-- «خروج» — مثل منوی دسکتاپ (قبلاً منوی موبایل راه خروج نداشت؛ تصمیم کاربر ۲۰۲۶-۱۰-۱۶) --}}
                    <form method="POST" action="{{ route('logout') }}" class="bs-mm-logout">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary w-100 mb-2"><i class="fa-solid fa-arrow-right-from-bracket bs-mm-account-icon"></i> خروج</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary w-100 mb-2"><i class="fa-regular fa-user bs-mm-account-icon"></i> ورود / ثبت‌نام</a>
                @endauth
            </div>
        </div>
