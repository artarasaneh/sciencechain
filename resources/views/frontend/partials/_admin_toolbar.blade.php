{{--
    نوار ادمین سراسری فرانت‌اند (شبیه admin bar وردپرس) — فقط برای
    کاربر لاگین‌شده با نقش admin/super-admin، بالای هدر هر صفحه‌ی سایت.

    معماری عمداً flexible: آیتم‌ها به‌جای هاردکد در خودِ HTML، از آرایه‌ی
    $adminToolbarItems ساخته می‌شن — افزودن/حذف/شرطی‌کردن آیتم جدید در
    آینده یعنی فقط این آرایه رو عوض کنی، نه خودِ markup رو.

    تشخیص «آیا صفحه‌ی فعلی یک Page واقعیه»: مستقل از اینکه کدوم route
    (page.show/blog.show/shop.show/...) match شده، همون روشی که
    PermalinkController خودش استفاده می‌کنه — پارامتر اصلی route فعلی
    (slug/postSlug/productSlug) رو می‌گیریم و مستقیم توی جدول pages
    جستجو می‌کنیم. اگه چیزی پیدا نشه (پست/محصول/آرشیو/خانه/جستجو/...)،
    فقط آیتم‌های «ویرایش برگه»/«ویرایش با آرت‌منتور» غایب می‌شن (اصل
    «هانست گپ» — RULES.md ۴.۵)، نه کل نوار.
--}}
@if(auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']))
    @php
        $atCurrentPage = null;
        try {
            $atRouteParams = request()->route() ? request()->route()->parameters() : [];
            $atSlug = $atRouteParams ? reset($atRouteParams) : null;
            if (is_string($atSlug) && $atSlug !== '') {
                $atCurrentPage = \App\Models\Page::where('slug', $atSlug)->first();
            }
            // صفحه‌ی خانه اگه با «برگه‌ی ایستا» تنظیم شده باشه (آرت‌منتور یا
            // ساده)، هیچ پارامتر route ای نداره — همون منطق
            // HomepageResolver::resolveStaticFrontPage() رو اینجا هم چک
            // می‌کنیم تا «ویرایش برگه»/«ویرایش با آرت‌منتور» اونجا هم باشه.
            if (!$atCurrentPage && request()->routeIs('home')
                && \App\Models\Setting::get('bootstrap_theme_home_display', 'static-page') === 'static-page'
                && preg_match('/^page:(\d+)$/', (string) \App\Models\Setting::get('bootstrap_theme_home_front_page', ''), $atHomeM)) {
                $atCurrentPage = \App\Models\Page::find((int) $atHomeM[1]);
            }
        } catch (\Throwable $e) {
            $atCurrentPage = null;
        }

        // ۲۰۲۶-۱۱-۱۶ — نوشته هم: تا امروز نوار فقط «ویرایش برگه» داشت، پس روی
        // صفحه‌ی یک مقاله هیچ راه میان‌بری به ویرایشش نبود. ترتیب «اول برگه بعد
        // نوشته» عیناً همان اولویت PermalinkController است، تا اگر نامکی در هر
        // دو جدول بود همان چیزی ویرایش شود که واقعاً رندر شده.
        $atCurrentPost = null;
        if (! $atCurrentPage) {
            try {
                if (isset($atSlug) && is_string($atSlug) && $atSlug !== '') {
                    $atCurrentPost = \App\Models\Post::where('slug', $atSlug)->first();
                }
            } catch (\Throwable $e) {
                $atCurrentPost = null;
            }
        }

        $adminToolbarItems = [];
        if ($atCurrentPage) {
            $adminToolbarItems[] = [
                'label' => 'ویرایش برگه',
                'url'   => route('admin.pages.edit', $atCurrentPage),
                'icon'  => 'fa-solid fa-file-pen',
            ];
            // ⚠️ `module_active()` تنها کافی نیست: ماژول می‌تواند در DB فعال باشد
            // ولی روت‌هایش در این پردازه ثبت نشده باشند — آن‌وقت `route()` پرت
            // می‌کند و چون میدل‌ور نوار همه‌ی Throwable را می‌گیرد، **کل نوار
            // بی‌صدا ناپدید می‌شود**، نه فقط این یک آیتم. (تست گرفت.)
            if (module_active('art-mentor') && \Illuminate\Support\Facades\Route::has('builder.edit')) {
                $adminToolbarItems[] = [
                    'label' => 'ویرایش با آرت‌منتور',
                    'url'   => route('builder.edit', $atCurrentPage),
                    'icon'  => 'fa-solid fa-swatchbook',
                ];
            }
        } elseif ($atCurrentPost) {
            $adminToolbarItems[] = [
                'label' => 'ویرایش نوشته',
                'url'   => route('admin.posts.edit', $atCurrentPost),
                'icon'  => 'fa-solid fa-pen-to-square',
            ];
            if (module_active('art-mentor') && \Illuminate\Support\Facades\Route::has('post-builder.edit')) {
                $adminToolbarItems[] = [
                    'label' => 'ویرایش با آرت‌منتور',
                    'url'   => route('post-builder.edit', $atCurrentPost),
                    'icon'  => 'fa-solid fa-swatchbook',
                ];
            }
            $adminToolbarItems[] = [
                'label' => 'دیدگاه‌های این نوشته',
                'url'   => route('admin.comments.index', ['post_id' => $atCurrentPost->id]),
                'icon'  => 'fa-solid fa-comments',
            ];
        }
        $adminToolbarItems[] = [
            'label' => 'سفارشی‌سازی',
            'url'   => route('admin.themes.bootstrap.customizer') . '?preview=' . urlencode(request()->getRequestUri()),
            'icon'  => 'fa-solid fa-sliders',
        ];
    @endphp
    <div id="atAdminToolbar">
        <span id="atAdminToolbarSite">{{ site_name() }}</span>
        <div id="atAdminToolbarItems">
            @foreach($adminToolbarItems as $atItem)
                <a href="{{ $atItem['url'] }}" target="_blank"><i class="{{ $atItem['icon'] }}" aria-hidden="true"></i> {{ $atItem['label'] }}</a>
            @endforeach
        </div>
    </div>
    <style>
        #atAdminToolbar {
            position: fixed; top: 0; left: 0; right: 0; z-index: 99999;
            height: 32px; background: #1a1a2e; color: #e2e8f0;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 14px; font-family: 'Vazirmatn', sans-serif; font-size: 12px;
            direction: rtl;
        }
        #atAdminToolbarSite { font-weight: 700; color: #818cf8; }
        #atAdminToolbarItems { display: flex; align-items: center; gap: 16px; }
        #atAdminToolbar a { color: #cbd5e1; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        #atAdminToolbar a:hover { color: #fff; }
        /* جای خالی بالای صفحه برای این نوار، تا چیزی زیرش گم نشه */
        body { margin-top: 32px; }
        /* ارتفاع همین نوار برای عناصر fixed/sticky قالب (سربرگ چسبان و …) تا زیرش نرن — بازدیدکننده‌ی
           بدون این نوار ⇒ متغیر تعریف نشده ⇒ fallback 0 (۲۰۲۶-۱۰-۱۶) */
        html { --bsc-admin-bar: 32px; }
    </style>
    <script>
        // داخل آیفریم پیش‌نمایش پنل سفارشی‌سازی، این نوار مزاحم/تکراریه — مخفی می‌شه
        // (دقیقاً همون تشخیص IN_PANEL که _admin_edit_pencils.blade.php استفاده می‌کنه).
        // این اسکریپت خودش بلافاصله بعد از <div id="atAdminToolbar"> در DOM
        // قرار داره، پس نیازی به صبر برای DOMContentLoaded نیست — همین الان
        // هم bar هم body وجود دارن.
        if (window.self !== window.top) {
            var bar = document.getElementById('atAdminToolbar');
            if (bar) bar.style.display = 'none';
            // marginTop='' فقط یک override اینلاین رو پاک می‌کنه، ولی
            // margin-top:32px از خودِ stylesheet (بالای همین فایل) میاد —
            // باید صریح override بشه، نه پاک.
            document.body.style.marginTop = '0';
            document.documentElement.style.setProperty('--bsc-admin-bar', '0px');
        }
    </script>
@endif
