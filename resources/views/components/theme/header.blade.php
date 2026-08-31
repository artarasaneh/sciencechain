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

{{-- ──────────────── انتخاب حالت هدر (سفارشی‌سازی قالب) ────────────────
     هرچند الان فقط یک حالت واقعاً پیاده شده (classic-1)، این include همان
     dispatcher ای است که با اضافه‌شدن هر حالت جدید (در config/theme.php +
     یک partial جدید در همین پوشه)، بقیه‌ی رندر را بدون تغییر نگه می‌دارد. --}}
@php
    $headerVariant = \App\Models\Setting::get('theme_header_variant', 'classic-1');
    if (! view()->exists("components.theme.headers.{$headerVariant}")) {
        $headerVariant = 'classic-1';
    }
@endphp
@include("components.theme.headers.{$headerVariant}")
