<?php

namespace Modules\ArtMentor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\ArtMentor\Support\LegacyWidgets;
use Modules\ArtMentor\Support\LoopItemCanvas;
use Modules\ArtMentor\Support\PageRenderer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PageBuilderController extends Controller
{
    /**
     * تبدیل محتوای متنی موجود به المان HTML در builder
     * اگر config خالی باشد ولی content متن داشته باشد،
     * یک container با یک HTML widget می‌سازیم — مثل Elementor
     */
    private function resolveBuilderConfig(Page $page): array
    {
        $config = $page->config;

        if (!empty($config['containers'])) {
            // ۲۰۲۶-۱۲-۰۸ — ویجت‌های ادغام‌شده (مثلاً «گالری تصاویر») به ویجت باقی‌مانده؛ ذخیره‌ی بعدی نوع تازه را می‌نویسد
            return LegacyWidgets::upgradeTree($config);
        }

        // config !== null یعنی صفحه قبلاً در builder باز/ذخیره شده —
        // حتی اگر containers خالی باشد، این یعنی خالی بودن عمدی است،
        // نه اینکه صفحه هرگز builder را ندیده. فقط وقتی config هنوز
        // null است (صفحه هرگز touch نشده) legacy content تبدیل می‌شود.
        $content = $config === null ? trim($page->content ?? '') : '';
        if ($content !== '') {
            return [
                'version'    => '1.0',
                'containers' => [
                    [
                        'id'     => 'auto-content-' . $page->id,
                        'type'   => 'container',
                        'layout' => [
                            'direction'     => 'column',
                            'containerType' => 'flex',
                            'width'         => ['value' => 100, 'unit' => '%'],
                        ],
                        'style'  => [
                            'padding'    => ['top' => 20, 'right' => 20, 'bottom' => 20, 'left' => 20, 'linked' => false, 'unit' => 'px'],
                            'margin'     => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => false, 'unit' => 'px'],
                            'background' => ['type' => 'none'],
                            'border'     => ['style' => 'none', 'width' => 0, 'color' => '', 'radius' => 0],
                            'shadow'     => ['type' => 'none'],
                        ],
                        'children' => [
                            [
                                'id'      => 'auto-text-' . $page->id,
                                'type'    => 'widget',
                                'widget'  => 'html',
                                'content' => ['html' => $content],
                                'style'   => [
                                    'padding' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => false, 'unit' => 'px'],
                                    'margin'  => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => false, 'unit' => 'px'],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
        }

        return ['version' => '1.0', 'containers' => []];
    }

    /**
     * نمایش ویرایشگر page builder برای صفحه داده‌شده
     */
    public function edit(Request $request, Page $page): View
    {
        $builderConfig     = $this->resolveBuilderConfig($page);
        $builderTitle      = $page->title;
        $builderSaveUrl    = route('builder.save', $page);
        $builderPublishUrl = route('builder.publish', $page);
        $builderPreviewUrl = '/page/' . $page->slug;
        // ادامه ۱۷۲ — «بازگشت به صفحه‌ای که این الگو رو ازش ساختیم/باز
        // کردیم». چون createLoopTemplate()/لینک «ویرایش این الگو» این
        // نشست رو با یک ناوبری کامل (نه SPA) باز می‌کنن، بدون این، کاربر
        // بعد از طراحی الگو هیچ راهی برای برگشت به صفحه‌ی اصلی نداشت —
        // فقط یک لینک ساده به همون URL، هیچ دیتایی ذخیره نمی‌شه. فقط
        // مسیرهای داخلیِ خودِ builder (`/builder/{id}`) پذیرفته می‌شن، نه
        // هر URL دلخواهی — جلوگیری از استفاده‌ی این پارامتر به‌عنوان یک
        // open-redirect عمومی.
        $returnTo = $request->query('return_to');
        $builderReturnUrl = (is_string($returnTo) && preg_match('#^/builder/\d+$#', $returnTo))
            ? $returnTo
            : null;
        // Optimistic-concurrency token — see save()'s matching check. Sent
        // to the client on load, echoed back on every save/beacon so the
        // server can detect "this write is based on stale data" (a tab
        // that's been idle while a newer save happened elsewhere) instead
        // of blindly overwriting. Root-caused a real data-loss incident
        // (2026-08-25): a stale sendBeacon flush from an idle tab silently
        // replaced a page's real, current content with an older in-memory
        // snapshot that predated it — full config overwrite by design
        // (autoSave/save() always send the whole tree, not a diff), no
        // revision history to recover from.
        $builderUpdatedAt = optional($page->updated_at)->toISOString();
        // ادامه ۱۷۵ — کاربر با «منبع پویا» گیر کرد («جایی نداره که») حتی
        // بعد از توضیح مستقیم — چون این فیلد دقیقاً همون شکل معمولیِ بقیه‌ی
        // فیلدها رو داره و هیچ نشونه‌ی بصریِ خاصی نداره که «همینه که دنبالشی».
        // این پرچم به کانواس اجازه می‌ده وقتی کاربر داخل خودِ یک صفحه‌ی
        // الگوی loop-item‌ه (نه هر صفحه‌ی معمولی)، یک بنر همیشه-نمایان و
        // غیرقابل‌چشم‌پوشی بالای کانواس نشون بده.
        $isLoopItemTemplate = $page->template_type === 'loop-item';
        // ۲۰۲۶-۱۲-۰۸ — کانواس نسخه‌ی ۲: iframe از خودِ صفحه‌ی منتشرشده + رندر بخش‌ها با
        // همان PageRenderer سایت (canvasFrame/canvasRender) — پیش‌فرض برگه‌ها. الگوی آیتم شبکه‌ی
        // حلقه صفحه‌ی خودش را ندارد ⇒ کانواس = بخش سایتی که شبکه‌ی میزبانش در آن است (Support\LoopItemCanvas).
        $builderCanvasFrameUrl  = route('builder.canvas-frame', $page);
        $builderCanvasRenderUrl = route('builder.canvas-render', $page);
        // نوار راهنمای کانواس: نام برگه‌ی میزبان (null = هنوز هیچ شبکه‌ای از الگو استفاده نکرده) و اینکه کارت‌ها
        // نمونه‌اند (منبع هنوز رکوردی ندارد)
        $loopHost            = $isLoopItemTemplate ? LoopItemCanvas::host($page) : null;
        $loopCanvasHostTitle = $loopHost ? $loopHost['page']?->title : null;
        $loopCanvasDemo      = $loopHost ? LoopItemCanvas::usesDemo($loopHost) : false;

        return view('artmentor::index', compact(
            'page',
            'builderConfig',
            'builderTitle',
            'builderSaveUrl',
            'builderPublishUrl',
            'builderPreviewUrl',
            'builderUpdatedAt',
            'builderReturnUrl',
            'isLoopItemTemplate',
            'builderCanvasFrameUrl',
            'builderCanvasRenderUrl',
            'loopCanvasHostTitle',
            'loopCanvasDemo'
        ));
    }

    /**
     * کانواس ویرایشگر (iframe) — همان view صفحه‌ی منتشرشده (artmentor::render) با همان
     * layout/CSS/JS قالب؛ تنها فرق: بخش‌ها را ویرایشگر از canvasRender() تزریق می‌کند
     * (پیش‌نویسِ در حافظه‌ی ویرایشگر، نه نسخه‌ی ذخیره‌شده) و لایه‌ی انتخاب/هاور
     * (_canvas_frame_scripts) اضافه می‌شود. رندر با PageRenderer::asVisitor() ⇒ سربرگ/ویجت‌های
     * وابسته به ورود همان چیزی را نشان می‌دهند که بازدیدکننده می‌بیند.
     *
     * @param  Page  $page
     * @return Response
     */
    public function canvasFrame(Page $page): Response
    {
        // ۲۰۲۶-۱۲-۰۸ — «قالب تک‌محصول»: برگه‌ای که در کاستومایزر قالب محصول است ⇒ کانواس همان صفحه‌ی محصول سایت
        // (همان view، لایوت و سئو) با یک محصول واقعی منتشرشده به‌جای «محصول جاری». برگه‌ای که فقط ویجت محصول دارد
        // (هنوز انتخاب نشده) همان render عادی خودش است و ویجت‌ها با محصول پیش‌نمایش پر می‌شوند (PageRenderer::boot)
        // ⇒ در هر دو حالت کانواس = همان صفحه‌ای که آدرسش نشان می‌دهد. Modules\ArtMentor\Support\ProductTemplate
        if (\App\Support\ShopTemplateSettings::isSingleTemplate($page)
            && \Modules\ArtMentor\Support\ProductTemplate::available()
            && ($product = \Modules\ArtMentor\Support\ProductTemplate::previewProduct()) !== null) {
            return response(PageRenderer::asVisitor(
                fn () => view('artmentor::single-product', ['page' => $page, 'product' => $product, 'pbCanvasFrame' => true]
                    + \Modules\ArtMentor\Support\ProductTemplate::viewData($page, $product))->render()
            ));
        }

        \App\Support\PageSeo::apply($page);

        // ۲۰۲۶-۱۲-۰۸ — «پاورقی‌ساز» (برگه‌ی __footer__) و «سربرگ‌ساز» (__header__) روی سایت داخل پاورقی/سربرگ
        // قالب رندر می‌شوند، نه در محتوای صفحه ⇒ نشانگر بخش‌ها همان‌جا می‌رود (frontend/partials/_footer.blade.php،
        // components/theme/header.blade.php) و محتوای صفحه خالی می‌ماند. بدون این، کانواس پاورقی را وسط صفحه روی
        // زمینه‌ی سفید و نسخه‌ی ذخیره‌شده‌اش را یک بار دیگر پایین نشان می‌داد.
        view()->share('pbCanvasFooter', $page->slug === '__footer__');
        view()->share('pbCanvasHeader', $page->slug === '__header__');

        // مثل بازدیدکننده (نه ادمین) — همان چیزی که صفحه‌ی منتشرشده نشان می‌دهد
        return response(PageRenderer::asVisitor(function () use ($page) {
            // الگوی آیتم حلقه: محتوای صفحه = بخش سایتی که شبکه‌ی میزبان در آن است؛ نشانگر کانواس در خانه‌ی اول
            $loopHtml = $page->template_type === 'loop-item'
                ? LoopItemCanvas::render(LoopItemCanvas::host($page), (array) ($page->config['containers'] ?? []))['html']
                : null;

            return view('artmentor::render', ['page' => $page, 'pbCanvasFrame' => true, 'pbCanvasLoopHtml' => $loopHtml])->render();
        }));
    }

    /**
     * رندر بخش‌های کانواس از روی config در حافظه‌ی ویرایشگر — با همان PageRenderer
     * صفحه‌ی منتشرشده. CSS کل برگه هر بار برمی‌گردد (ارزان و بدون کوئری سنگین)؛ HTML فقط
     * برای بخش‌هایی که ویرایشگر خواسته (sections خالی = همه).
     *
     * @param  Request  $request
     * @param  Page  $page
     * @return JsonResponse
     */
    public function canvasRender(Request $request, Page $page): JsonResponse
    {
        $request->validate([
            'containers' => 'present|array',
            'sections'   => 'nullable|array',
        ]);

        $containers = array_values(array_filter((array) $request->input('containers', []), 'is_array'));
        $wanted     = array_map('strval', (array) $request->input('sections', []));

        // ۲۰۲۶-۱۲-۰۹ — «فیلتر طبقه‌بندی» در کانواس: کلیک روی فیلتر ⇒ ویرایشگر پارامترهای pbf-* را می‌فرستد تا شبکه‌ی
        // حلقه و خودِ فیلترها مثل سایت (همان آدرس) رندر شوند. فقط همین پارامترها، نه query دلخواه.
        foreach ((array) $request->input('query', []) as $k => $v) {
            if (is_string($k) && is_string($v) && preg_match('/^' . preg_quote(\Modules\ArtMentor\Support\TaxonomyFilter::PREFIX, '/') . '[a-f0-9]{7}-(category|tag)(-op)?$/', $k)) {
                $request->query->set($k, $v);
            }
        }

        // همان مسیر راهنمای (breadcrumb) صفحه‌ی منتشرشده: برگه‌ی عادی ⇒ PageSeo (مثل canvasFrame/PageController)؛
        // قالب تک‌محصول انتخاب‌شده ⇒ مسیر محصول پیش‌نمایش (ProductTemplate::prepare در boot)، مثل صفحه‌ی محصول سایت
        if (! \App\Support\ShopTemplateSettings::isSingleTemplate($page)) {
            \App\Support\PageSeo::apply($page);
        }

        $start = microtime(true);
        if ($page->template_type === 'loop-item') {
            return $this->canvasRenderLoopItem($page, $containers, $wanted, $start);
        }
        [$css, $sections] = PageRenderer::asVisitor(function () use ($page, $containers, $wanted) {
            $loopRecord = PageRenderer::boot($page, $containers);
            $sections   = [];
            foreach ($containers as $container) {
                $id = (string) ($container['id'] ?? '');
                if ($id === '' || ($wanted !== [] && !in_array($id, $wanted, true))) {
                    continue;
                }
                $sections[$id] = PageRenderer::section($container, $loopRecord);
            }

            return [PageRenderer::css($containers), $sections];
        });

        return response()->json([
            'responsiveCss' => $css['responsive'],
            'customCss'     => $css['custom'],
            'sections'      => (object) $sections,
            'ms'            => (int) round((microtime(true) - $start) * 1000),
        ]);
    }

    /**
     * canvasRender برای «الگوی آیتم حلقه»: بخش‌ها = کانتینرهای ریشه‌ی الگو در خانه‌ی اول شبکه‌ی میزبان (همان
     * عمق/زمینه/رکورد سایت)، + کارت‌های کناری (loopGhosts) با همان پیش‌نویس و CSS بخش میزبان.
     *
     * @param  Page  $page
     * @param  array  $containers  پیش‌نویس الگو
     * @param  string[]  $wanted
     * @param  float  $start
     * @return JsonResponse
     */
    private function canvasRenderLoopItem(Page $page, array $containers, array $wanted, float $start): JsonResponse
    {
        [$css, $out] = PageRenderer::asVisitor(function () use ($page, $containers) {
            $host = LoopItemCanvas::host($page);

            return [LoopItemCanvas::css($host, $page, $containers), LoopItemCanvas::render($host, $containers)];
        });

        $sections = $wanted === [] ? $out['sections'] : array_intersect_key($out['sections'], array_flip($wanted));

        return response()->json([
            'responsiveCss' => $css['responsive'],
            'customCss'     => $css['custom'],
            'sections'      => (object) $sections,
            'loopGhosts'    => $out['ghosts'],
            'ms'            => (int) round((microtime(true) - $start) * 1000),
        ]);
    }

    /**
     * رندر عمومی صفحه — همان منطق page.show، اما مستقل از Front\PageController
     */
    public function render(string $slug): View
    {
        $page = Page::where('slug', $slug)->firstOrFail();

        if (!empty($page->config['containers'])) {
            return view('artmentor::render', compact('page'));
        }

        abort_unless($page->status === 'published', 404);

        return view('frontend.page.show', compact('page'));
    }

    /**
     * ذخیره config کانتینرها
     */
    public function save(Request $request, Page $page): JsonResponse
    {
        $request->validate(['config' => 'required|array']);

        // Optimistic-concurrency guard — see edit()'s $builderUpdatedAt
        // comment for the full incident this fixes. known_updated_at is
        // the page's updated_at timestamp AS OF the moment this client's
        // in-memory config was last synced with the server (initial load,
        // or its own last successful save). If a DIFFERENT write has
        // happened since (another tab, or this same tab's own newer save
        // racing an older debounced/beacon one), $page's real current
        // updated_at will have moved past what this client still thinks
        // it is — proceeding would silently replace whatever that newer
        // write contains with this client's older, more-stale full
        // snapshot. Refetch (not the route-model-bound $page, which is a
        // snapshot from request start) so a write that happened moments
        // ago within this same request cycle is still caught. Absent
        // entirely = old client/JS bundle that predates this field —
        // still allowed through rather than breaking existing behavior,
        // since only cases that SEND the field can be verified.
        $knownUpdatedAt = $request->input('known_updated_at');
        if ($knownUpdatedAt !== null) {
            $current = $page->fresh();
            $currentIso = optional($current->updated_at)->toISOString();
            if ($currentIso !== null && $currentIso !== $knownUpdatedAt) {
                return response()->json([
                    'success' => false,
                    'conflict' => true,
                    'message' => 'این صفحه توسط یک نشست دیگر تغییر کرده — برای جلوگیری از از بین رفتن داده، این ذخیره رد شد. صفحه را از نو باز کنید.',
                ], 409);
            }
        }

        $config = $request->input('config');
        $config['containers'] = $this->normalizeWidths($config['containers'] ?? []);

        $page->update(['config' => $config]);

        return response()->json([
            'success' => true,
            'message' => 'ذخیره شد',
            'updated_at' => optional($page->fresh()->updated_at)->toISOString(),
        ]);
    }

    /**
     * تغییر وضعیت صفحه به منتشرشده
     */
    public function publish(Page $page): JsonResponse
    {
        $page->update(['status' => 'published']);

        // ادامه ۱۷۱ — باگ واقعیِ از‌قبل‌موجود، پیدا‌شده حین تست: `update()`
        // بالا خودش `updated_at` رو بمب می‌زنه، ولی چون این مقدار جدید
        // هیچ‌وقت به کلاینت برنمی‌گشت، `this.knownUpdatedAt` سمت JS
        // (که publish() خودش درست *قبل* از همین فراخوانی، از پاسخ save()
        // سینک کرده بود) بلافاصله stale می‌شد — هر save بعدی (حتی چند
        // میلی‌ثانیه بعد) با ۴۰۹ conflict رد می‌شد، با اینکه هیچ نویسنده‌ی
        // دیگه‌ای واقعاً وجود نداشت.
        return response()->json([
            'success'    => true,
            'message'    => 'منتشر شد',
            'updated_at' => optional($page->fresh()->updated_at)->toISOString(),
        ]);
    }

    /**
     * لیست دسته‌بندی‌های مطالب برای dropdown در تنظیمات المان‌های posts
     */
    public function postCategories(): JsonResponse
    {
        $categories = \App\Models\Category::orderBy('name')
            ->get(['id', 'name', 'slug']);

        return response()->json($categories);
    }

    /**
     * لیست منوهای واقعی (location/name/items کامل) برای فیلد «منو» ویجت
     * نوار ناوبری — دقیقاً معادل «WordPress menu picker» خودِ المنتور.
     * items کامل هم برمی‌گرده (نه فقط اسم) چون کانواس برای پیش‌نمایش
     * زنده به دیتای واقعی زیرمنو/فرزندان نیاز داره، نه فقط عنوان منو.
     */
    public function menus(): JsonResponse
    {
        $menus = \App\Models\Menu::orderBy('name')
            ->get(['id', 'name', 'location', 'items']);

        return response()->json($menus);
    }

    /**
     * لیست ترکیبیِ دسته‌بندی+برچسبِ محصولات (ماژول Shop) — برای فیلد
     * «شرط» ویجت «محصولات». هر آیتم {type,id,label}؛ مستقیم از
     * Modules\Shop\Models\ProductCategory/ProductTag (همون مدل‌هایی که
     * واقعاً به Product::categories()/tags() وصل‌ان — نه App\Models\
     * ProductCategory که جای دیگه‌ای از این پروژه استفاده می‌شه ولی به
     * رابطه‌ی واقعی محصول متصل نیست).
     */
    public function productTerms(): JsonResponse
    {
        $categories = \Modules\Shop\Models\ProductCategory::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($c) => ['type' => 'category', 'id' => $c->id, 'label' => $c->name]);

        $tags = \Modules\Shop\Models\ProductTag::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($t) => ['type' => 'tag', 'id' => $t->id, 'label' => $t->name]);

        return response()->json($categories->concat($tags)->values());
    }

    /**
     * فروشندگانی که حداقل یک محصول دارن — برای فیلد «نویسنده» ویجت
     * «محصولات» (این پروژه فیلد جدای «author» ندارد؛ seller_id/seller()
     * روی Product دقیقاً همون نقش رو داره). عمداً distinct روی
     * seller_id مستقیم از Product گرفته می‌شه، نه یک رابطه‌ی معکوس
     * User::products() که وجودش تأیید نشده.
     */
    public function productSellers(): JsonResponse
    {
        $sellerIds = \Modules\Shop\Models\Product::query()
            ->whereNotNull('seller_id')
            ->distinct()
            ->pluck('seller_id');

        $sellers = \App\Models\User::whereIn('id', $sellerIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($u) => ['id' => $u->id, 'label' => $u->name]);

        return response()->json($sellers);
    }

    /**
     * جستجوی محصولات با متن — برای «انتخاب دستی محصولات» (منبع=بخش
     * دستی) و «محصول مرجع» (منبع=مرتبط) ویجت «محصولات».
     */
    public function productSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = \Modules\Shop\Models\Product::query();
        if ($q !== '') {
            $query->where('title', 'like', '%' . $q . '%');
        }
        $products = $query->orderByDesc('created_at')
            ->limit(30)
            ->get(['id', 'title', 'slug'])
            // ادامه ۲۰۲۶-۰۹-۲۶ — «slug» به پاسخ اضافه شد تا ویجت «صفحه‌های
            // فروشگاه» (shop-pages) بتونه لینک واقعی محصول انتخاب‌شده رو
            // همون لحظه (بدون round-trip دوم) بسازه؛ مصرف‌کننده‌های قبلی
            // (انتخاب چندتایی/محصول مرجع) این کلید اضافه رو نادیده می‌گیرن.
            ->map(fn ($p) => ['id' => $p->id, 'label' => $p->title, 'slug' => $p->slug]);

        return response()->json($products);
    }

    /**
     * ادامه ۱۸۱ — معادل‌های postTerms/postAuthors/postSearch،
     * projectTerms/projectAuthors/projectSearch، pageSearch برای کوئری
     * «شبکه حلقه»/«چرخ و فلک حلقه» (منابع posts/projects/pages)، دقیقاً
     * همون الگوی productTerms/productSellers/productSearch بالا. برگه
     * هیچ ستون نویسنده/تاکسونومی ندارد (چک‌شده با Schema::getColumnListing)
     * — پس فقط pageSearch لازمه، نه pageTerms/pageAuthors (Honest Gap،
     * RULES.md ۴.۵).
     */
    public function postTerms(): JsonResponse
    {
        $categories = \App\Models\Category::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($c) => ['type' => 'category', 'id' => $c->id, 'label' => $c->name]);

        $tags = \App\Models\Tag::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($t) => ['type' => 'tag', 'id' => $t->id, 'label' => $t->name]);

        return response()->json($categories->concat($tags)->values());
    }

    public function postAuthors(): JsonResponse
    {
        $userIds = \App\Models\Post::query()->whereNotNull('user_id')->distinct()->pluck('user_id');

        $authors = \App\Models\User::whereIn('id', $userIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($u) => ['id' => $u->id, 'label' => $u->name]);

        return response()->json($authors);
    }

    public function postSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = \App\Models\Post::query();
        if ($q !== '') {
            $query->where('title', 'like', '%' . $q . '%');
        }
        $posts = $query->orderByDesc('published_at')
            ->limit(30)
            ->get(['id', 'title', 'slug'])
            ->map(fn ($p) => ['id' => $p->id, 'label' => $p->title, 'slug' => $p->slug]);

        return response()->json($posts);
    }

    public function projectTerms(): JsonResponse
    {
        $categories = \App\Models\ProjectCategory::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($c) => ['type' => 'category', 'id' => $c->id, 'label' => $c->name]);

        $tags = \App\Models\ProjectTag::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($t) => ['type' => 'tag', 'id' => $t->id, 'label' => $t->name]);

        return response()->json($categories->concat($tags)->values());
    }

    public function projectAuthors(): JsonResponse
    {
        $userIds = \App\Models\Project::query()->whereNotNull('user_id')->distinct()->pluck('user_id');

        $authors = \App\Models\User::whereIn('id', $userIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($u) => ['id' => $u->id, 'label' => $u->name]);

        return response()->json($authors);
    }

    public function projectSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = \App\Models\Project::query();
        if ($q !== '') {
            $query->where('title', 'like', '%' . $q . '%');
        }
        $projects = $query->orderByDesc('published_at')
            ->limit(30)
            ->get(['id', 'title', 'slug'])
            ->map(fn ($p) => ['id' => $p->id, 'label' => $p->title, 'slug' => $p->slug]);

        return response()->json($projects);
    }

    public function pageSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = Page::query();
        if ($q !== '') {
            $query->where('title', 'like', '%' . $q . '%');
        }
        $pages = $query->orderBy('title')
            ->limit(30)
            ->get(['id', 'title', 'slug'])
            ->map(fn ($p) => ['id' => $p->id, 'label' => $p->title, 'slug' => $p->slug]);

        return response()->json($pages);
    }

    /**
     * ادامه ۱۷۱ — لیست الگوهای «شبکه حلقه» (Loop Item، دقیقاً معادل
     * Loop Item Template های واقعی المنتور) برای دراپ‌داون «انتخاب الگو».
     * فقط الگوهایی که loop_source شون با source درخواستی یکی است برگردونده
     * می‌شن — تا انتخاب یک الگوی «محصولات» روی یک حلقه‌ی «مطالب» ممکن نباشه
     * (چون فیلدهای پویای اون الگو، مثل قیمت، برای Post معنی ندارن و بی‌صدا
     * چیزی رندر نمی‌کنن).
     */
    public function loopTemplates(Request $request): JsonResponse
    {
        $source = $request->get('source', 'posts');

        // ۲۰۲۶-۱۲-۰۹ — منبع «همه»ی ویجت «جستجو»: همه‌ی الگوهای آیتم حلقه (برچسب‌های پویا برای هر رکورد جدا حل می‌شوند)
        $templates = Page::query()
            ->where('template_type', 'loop-item')
            ->when($source !== 'all', fn ($q) => $q->where('loop_source', $source))
            ->orderByDesc('updated_at')
            ->get(['id', 'title']);

        return response()->json($templates);
    }

    /**
     * «قالب تک‌محصول» نمونه (پیش‌نویس) — چیدمان کامل صفحه‌ی محصول با ویجت‌های بخش «محصول»
     * (Support\ProductTemplateSample). انتخاب آن به‌عنوان قالب با خود کاربر است (کاستومایزر).
     *
     * @return JsonResponse {success, id, title, editUrl}
     */
    public function createProductTemplate(): JsonResponse
    {
        $page = \Modules\ArtMentor\Support\ProductTemplateSample::create();

        return response()->json([
            'success' => true,
            'id'      => $page->id,
            'title'   => $page->title,
            'editUrl' => route('builder.edit', $page),
        ]);
    }

    /**
     * ادامه ۱۷۱ — ساخت یک الگوی جدید و کاملاً مستقل «شبکه حلقه» — دقیقاً
     * همون الگوی از‌قبل‌تأییدشده‌ی Header/Footer Builder (یک Page مخفیِ
     * فقط-برای-بیلدر، با slug شروع‌شونده با `__` تا از گارد امنیتیِ
     * از‌قبل‌موجود Front\PageController::show() به‌صورت رایگان بهره ببره)،
     * با این تفاوت که اینجا می‌تونه چندین الگوی مجزا وجود داشته باشه (نه
     * singleton مثل هدر/فوتر)، پس هر بار یک slug یکتا (Str::uuid) می‌سازیم.
     */
    public function createLoopTemplate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'  => 'required|string|max:200',
            // ادامه ۱۸۱ — projects/pages اضافه شدن (Elementor-parity source
            // expansion). manual/related/current_query اینجا معتبر نیستن:
            // اون‌ها source خامِ خودِ مدل رو مشخص نمی‌کنن، JS قبل از فراخوانی
            // این endpoint به itemType واقعی (posts/products/projects/pages)
            // یا 'posts' (برای current_query) نگاشتشون می‌کنه.
            'source' => 'required|in:posts,products,projects,pages,post-categories,product-categories',
        ]);

        // 🐛 ۲۰۲۶-۱۲-۰۸ — template_type/loop_source در $fillable مدل هسته‌ی Page نیستند (ستون‌های همین ماژول‌اند)
        // ⇒ Page::create بی‌صدا دورشان می‌انداخت: الگوی تازه یک برگه‌ی پیش‌نویس معمولی می‌شد، در فهرست «انتخاب
        // الگو» (loopTemplates) نمی‌آمد و ویرایشگرش آن را الگوی حلقه نمی‌شناخت. forceFill فقط برای همین دو ستون.
        $page = new Page([
            'title'   => $data['title'],
            'slug'    => '__loop-item-' . Str::uuid() . '__',
            'status'  => 'draft',
            'content' => '',
            'config'  => ['version' => '1.0', 'containers' => []],
        ]);
        $page->forceFill([
            'template_type' => 'loop-item',
            'loop_source'   => $data['source'],
        ])->save();

        return response()->json([
            'success' => true,
            'id'      => $page->id,
            'title'   => $page->title,
            'editUrl' => route('builder.edit', $page),
        ]);
    }

    /**
     * ادامه ۱۷۳ — قانون دائمی «canvas-live-parity»: هر چیزی که سایت
     * منتشرشده نشون می‌ده باید همون لحظه توی کانواس ویرایشگر هم دیده بشه،
     * نه فقط بعد از publish. چون کانواس (JS محض) هیچ‌وقت به دیتابیس
     * دسترسی نداره، این endpoint دقیقاً همون تابع سمت سرور که سایت واقعی
     * استفاده می‌کنه (`pbRenderLoopGridItems()`) رو با تنظیمات فعلیِ
     * (ذخیره‌نشده‌ی) کاربر صدا می‌زنه و HTML واقعیِ رکوردهای واقعی رو
     * برمی‌گردونه — یک reimplementation جدا توی JS نیست، دقیقاً همون
     * PHP renderer، پس هیچ‌وقت با سایت منتشرشده واگرا نمی‌شه.
     */
    public function loopGridPreview(Request $request): JsonResponse
    {
        // ⚠️ فقط برای اعتبارسنجی صدا زده می‌شه — خروجیِ validate() استفاده
        // نمی‌شه، چون Laravel فقط کلیدهای صریحاً rule-دار (اینجا فقط
        // loopGrid.source) رو توی آرایه‌ی nested برمی‌گردونه؛ بقیه‌ی
        // فیلدهای loopGrid (از جمله templatePageId، دقیقاً همونی که این
        // endpoint براش ساخته شده) بی‌صدا حذف می‌شدن — پیدا شد با تست
        // مستقیم، نه فرض. دیتای واقعی از $request->input() خام می‌آد.
        $request->validate([
            'loopGrid'          => 'required|array',
            // ادامه ۱۸۱ — projects/pages/manual/current_query/related
            // اضافه شدن (Elementor-parity source expansion).
            'loopGrid.source'   => 'required|in:posts,products,projects,pages,post-categories,product-categories,manual,current_query,related',
            'containerType'     => 'nullable|in:loop-grid,loop-carousel',
            'gridCols'          => 'nullable|integer|min:1|max:12',
            'loopCarousel'      => 'nullable|array',
        ]);

        // توابع pbRenderLoopGridItems/pbRenderLoopCarouselItems/pbLoopGridQuery/
        // pbRenderContainerList فقط داخل این partial تعریف شدن (guard شده با
        // function_exists) — رندر یک‌بارش (بدون خروجی قابل‌مشاهده‌ای، فقط
        // تعریف تابع‌ها) دقیقاً همون کاری‌ه که render.blade.php با @include
        // انجام می‌ده.
        view('artmentor::partials._render_functions')->render();

        $containerType = $request->input('containerType', 'loop-grid');
        // ⚠️ همون درسِ loopGrid: خروجیِ validate() برای فیلدهای nested
        // بدون rule صریح (اینجا هر فیلد loopCarousel به‌جز خودِ کلید
        // بیرونی) استفاده نمی‌شه — دیتای واقعی از $request->input() خام.
        $container = [
            'id'           => 'preview',
            'layout'       => ['gridCols' => (int) $request->input('gridCols', 3)],
            'loopGrid'     => (array) $request->input('loopGrid', []),
            'loopCarousel' => (array) $request->input('loopCarousel', []),
        ];

        $pagination = '';
        if ($containerType === 'loop-carousel') {
            $html = pbRenderLoopCarouselItems($container, 0, [], null, 'preview');
        } else {
            // ادامه ۱۸۳ — صفحه‌بندی باید جدا از آیتم‌ها برگردونده بشه: کانواس
            // اون رو بیرونِ ناحیه‌ی grid (نه یک آیتم دیگه‌ی همون grid) تزریق
            // می‌کنه — دقیقاً مثل سایت منتشرشده که pagination بعد از بسته‌شدن
            // `.pb-ci` می‌آد، نه داخلش (renderContainer() در _render_functions).
            [$html, $pagination] = pbRenderLoopGridItems($container, 0, [], null, 'preview');
        }

        return response()->json(['html' => $html, 'pagination' => $pagination]);
    }

    /**
     * ادامه ۱۷۸ — همون قانون canvas-live-parity، این‌بار برای ویجت
     * «محصولات» (که یک ویجت معمولیه، نه یک containerType جدا مثل
     * loop-grid). دقیقاً همون تابعی که سایت منتشرشده استفاده می‌کنه
     * (`pbRenderProductsGridInner()`) رو با تنظیمات فعلیِ (ذخیره‌نشده‌ی)
     * ویجت صدا می‌زنه و فقط محتوای داخلی گرید رو برمی‌گردونه — بدون هیچ
     * wrapper سطح-ویجتی (پدینگ/مارجین/بردر عمومی که pbRenderWidget() جدا
     * اضافه می‌کنه)، چون کانواس خودش این wrapper رو با
     * generateWidgetStyle() می‌سازه؛ اگه اینجا هم wrapper اضافه می‌شد،
     * دقیقاً همون کلاس باگ «پدینگ دوبل» تکرار می‌شد.
     */
    public function productsPreview(Request $request): JsonResponse
    {
        $request->validate([
            'content'   => 'required|array',
            'widgetId'  => 'nullable|string',
        ]);

        view('artmentor::partials._render_functions')->render();

        $html = pbRenderProductsGridInner(
            (array) $request->input('content', []),
            (string) $request->input('widgetId', 'preview')
        );

        return response()->json(['html' => $html]);
    }

    /**
     * canvas-live-parity: پیش‌نمایش زنده‌ی ویجت مستقل «نوشته‌ها»
     * (posts، بازسازی کامل Posts واقعی المنتور). عیناً الگوی
     * productsPreview() بالا.
     */
    public function postsPreview(Request $request): JsonResponse
    {
        $request->validate([
            'content'  => 'required|array',
            'widgetId' => 'nullable|string',
        ]);

        view('artmentor::partials._render_functions')->render();

        $html = pbRenderPostsInner(
            (array) $request->input('content', []),
            (string) $request->input('widgetId', 'preview')
        );

        return response()->json(['html' => $html]);
    }

    /**
     * canvas-live-parity: پیش‌نمایش زنده‌ی ویجت «نمونه کار» (portfolio، Portfolio المنتور پرو).
     * همان view سایت منتشرشده (artmentor::widgets.portfolio) ⇒ کانواس و سایت واگرا نمی‌شوند.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function portfolioPreview(Request $request): JsonResponse
    {
        $request->validate([
            'content'  => 'required|array',
            'widgetId' => 'nullable|string',
            'device'   => 'nullable|in:desktop,tablet,mobile',
        ]);

        view('artmentor::partials._render_functions')->render();

        $html = view('artmentor::widgets.portfolio', [
            'content' => (array) $request->input('content', []),
            'widget'  => ['id' => (string) $request->input('widgetId', 'preview')],
            'preview' => true,
            'device'  => (string) $request->input('device', 'desktop'),
        ])->render();

        return response()->json(['html' => $html]);
    }

    /**
     * ادامه ۲۰۲۶-۱۰-۲۰ — صفحه‌بندی AJAX واقعیِ ویجت «نوشته‌ها» روی سایت
     * منتشرشده (عمومی، بدون نیاز به لاگین — دقیقاً همون الگوی
     * productsWidgetPage()/loopGridWidgetPage() بالا): حالت‌های شماره‌دار
     * با loadType='ajax' کل ویجت رو دوباره رندر می‌کنن (مثل محصولات)؛
     * «روی کلیک بارگذاری کنید»/«اسکرول بی‌نهایت» فقط آیتم‌های صفحه‌ی هدف
     * رو برمی‌گردونن (target_page) تا runtime به انتهای گرید موجود append
     * کنه، نه کل ویجت رو جایگزین کنه.
     */
    public function postsWidgetPage(Page $page, Request $request): JsonResponse
    {
        $widgetId = (string) $request->query('widget_id', '');
        if ($widgetId === '') {
            return response()->json(['html' => ''], 404);
        }

        view('artmentor::partials._render_functions')->render();

        $content = pbFindWidgetContent(LegacyWidgets::upgradeTree($page->config['containers'] ?? []), $widgetId);
        if ($content === null) {
            return response()->json(['html' => '<div style="text-align:center;padding:40px 20px;color:#94a3b8">این ویجت پیدا نشد</div>'], 404);
        }

        $type = $content['paginationType'] ?? 'none';
        if ($type === 'load-more' || $type === 'infinite-scroll') {
            $pageParam  = !empty($content['pagination']['perInstance']) ? ('posts_page_' . $widgetId) : 'posts_page';
            $targetPage = max(1, (int) $request->query('target_page', 1));
            // همون ترفند productsWidgetPage/loopGridWidgetPage: pbRenderPostsInner()
            // خودش صفحه رو از request()->query($pageParam) می‌خونه، پس
            // target_page رو زیر همون کلید توی query واقعی تزریق می‌کنیم —
            // یک‌بار تعریف «کدوم صفحه» فقط داخل خودِ رندرر می‌مونه.
            $request->query->set($pageParam, (string) $targetPage);

            $perPage = max(1, min((int) ($content['postsPerPage'] ?? 6), 100));
            [, $total] = pbLoopGridQuery($content, $targetPage, $perPage);

            $itemsHtml      = pbRenderPostsInner($content, $widgetId, true);
            $paginationHtml = pbRenderPostsPagination($content, $widgetId, $targetPage, $total, $perPage, $pageParam);

            return response()->json(['itemsHtml' => $itemsHtml, 'paginationHtml' => $paginationHtml]);
        }

        $html = pbRenderPostsInner($content, $widgetId);

        return response()->json(['html' => $html]);
    }

    /**
     * همون canvas-live-parity، برای ویجت مستقل «دسته‌های محصولات».
     * عیناً الگوی productsPreview() بالا؛ بدون
     * صفحه‌بندی (این ویجت pagination نداره).
     */
    public function productCategoriesPreview(Request $request): JsonResponse
    {
        $request->validate([
            'content'  => 'required|array',
            'widgetId' => 'nullable|string',
        ]);

        view('artmentor::partials._render_functions')->render();

        $html = pbRenderProductCategoriesGridInner((array) $request->input('content', []));

        return response()->json(['html' => $html]);
    }

    /**
     * canvas-live-parity برای ویجت «سبد خرید منو» — عیناً الگوی
     * productsPreview() بالا. دیتای واقعی سبد (session-based) از
     * CartService خونده می‌شه، یعنی سبد خودِ ادمینِ لاگین‌شده توی
     * ویرایشگر نمایش داده می‌شه، نه یک placeholder.
     */
    public function cartMenuPreview(Request $request): JsonResponse
    {
        $request->validate([
            'content'  => 'required|array',
            'widgetId' => 'nullable|string',
        ]);

        view('artmentor::partials._render_functions')->render();

        $html = pbRenderCartMenuInner(
            (array) $request->input('content', []),
            (string) $request->input('widgetId', 'preview')
        );

        return response()->json(['html' => $html]);
    }

    /**
     * endpoint عمومی (بدون نیاز به لاگین ادمین، دقیقاً مثل productsWidgetPage()
     * بالا) برای رفرش AJAX واقعیِ «سبد خرید منو» روی سایت منتشرشده — بعد
     * از افزودن/حذف یک آیتم، بدون رفرش کل صفحه.
     */
    public function cartMenuWidgetPage(Page $page, Request $request): JsonResponse
    {
        $widgetId = (string) $request->query('widget_id', '');
        if ($widgetId === '') {
            return response()->json(['html' => ''], 404);
        }

        view('artmentor::partials._render_functions')->render();

        $content = pbFindWidgetContent(LegacyWidgets::upgradeTree($page->config['containers'] ?? []), $widgetId);
        if ($content === null) {
            return response()->json(['html' => '<div style="text-align:center;padding:40px 20px;color:#94a3b8">این ویجت پیدا نشد</div>'], 404);
        }

        $html = pbRenderCartMenuInner($content, $widgetId);

        return response()->json(['html' => $html]);
    }

    /**
     * ادامه ۱۷۹ — endpoint عمومی (بدون نیاز به لاگین ادمین، دقیقاً مثل
     * `/form-submit`) که صفحه‌بندیِ AJAX واقعیِ ویجت «محصولات» رو روی
     * سایت منتشرشده ممکن می‌کنه — بدون این endpoint، هر کلیک روی شماره‌ی
     * صفحه مجبور بود کل صفحه رو رفرش کنه. برخلاف productsPreview() (که
     * تنظیمات ویجت رو مستقیم از request می‌گیره، برای پیش‌نمایش زنده‌ی
     * ذخیره‌نشده‌ی کانواس)، این یکی تنظیماتِ واقعاً ذخیره‌شده‌ی همون ویجت رو
     * از خودِ صفحه‌ی منتشرشده (با pbFindWidgetContent()) می‌خونه — چون
     * بازدیدکننده‌ی واقعی سایت هیچ‌وقت دیتای ویجت رو در اختیار نداره، فقط
     * می‌دونه کدوم صفحه و کدوم widgetId.
     */
    public function productsWidgetPage(Page $page, Request $request): JsonResponse
    {
        $widgetId = (string) $request->query('widget_id', '');
        if ($widgetId === '') {
            return response()->json(['html' => ''], 404);
        }

        view('artmentor::partials._render_functions')->render();

        $content = pbFindWidgetContent(LegacyWidgets::upgradeTree($page->config['containers'] ?? []), $widgetId);
        if ($content === null) {
            return response()->json(['html' => '<div style="text-align:center;padding:40px 20px;color:#94a3b8">این ویجت پیدا نشد</div>'], 404);
        }

        $html = pbRenderProductsGridInner($content, $widgetId);

        return response()->json(['html' => $html]);
    }

    /**
     * ادامه ۱۸۳ — صفحه‌بندی AJAX واقعیِ «شبکه حلقه» روی سایت منتشرشده
     * (عمومی، بدون نیاز به لاگین — دقیقاً همون الگوی productsWidgetPage
     * بالا): شماره‌دارها با loadType='ajax'، «روی کلیک بارگذاری کنید»،
     * «اسکرول بی‌نهایت». container_id کل کانتینر loop-grid رو (نه فقط
     * content یک ویجت) با pbFindLoopGridContainer() پیدا می‌کنه، چون
     * pbRenderLoopGridItems() به layout.gridCols/loopGrid کامل نیاز داره.
     */
    public function loopGridWidgetPage(Page $page, Request $request): JsonResponse
    {
        $containerId = (string) $request->query('container_id', '');
        if ($containerId === '') {
            return response()->json(['itemsHtml' => '', 'paginationHtml' => ''], 404);
        }

        view('artmentor::partials._render_functions')->render();

        $container = pbFindLoopGridContainer($page->config['containers'] ?? [], $containerId);
        if ($container === null) {
            return response()->json(['itemsHtml' => '<div style="text-align:center;padding:40px 20px;color:#94a3b8">این شبکه حلقه پیدا نشد</div>', 'paginationHtml' => ''], 404);
        }

        // صفحه‌ی هدف رو مستقیم توی query request تزریق می‌کنیم — دقیقاً
        // همون پارامتری که pbRenderLoopGridItems خودش برای تعیین صفحه
        // می‌خونه (این‌جوری منطق «صفحه‌بندی فردی»/نام پارامتر یک‌بار، فقط
        // داخل خودِ pbRenderLoopGridItems، تعریف می‌مونه).
        $targetPage = max(1, (int) $request->query('target_page', 1));
        $perInstance = !empty($container['loopGrid']['pagination']['perInstance']);
        $pageParam = $perInstance ? ('loop_page_' . $containerId) : 'loop_page';
        $request->query->set($pageParam, (string) $targetPage);

        // ۲۰۲۶-۱۲-۰۹ — «فیلتر طبقه‌بندی»: پیوندهای صفحه‌بندی پاسخ باید آدرس صفحه‌ی بازدیدکننده را داشته باشند (با همان
        // پارامترهای فیلتر)، نه آدرس همین endpoint. فقط مسیر نسبی همین سایت پذیرفته می‌شود.
        $pbUrl = $request->query('pb_url');
        $request->query->remove('pb_url');
        if (is_string($pbUrl) && str_starts_with($pbUrl, '/') && !str_starts_with($pbUrl, '//') && !str_contains($pbUrl, '\\')) {
            $parts = parse_url($pbUrl);
            if (is_array($parts)) {
                parse_str((string) ($parts['query'] ?? ''), $baseQuery);
                unset($baseQuery[$pageParam]);
                $request->attributes->set('pb_loop_base', ['url' => url((string) ($parts['path'] ?? '/')), 'query' => $baseQuery]);
            }
        }

        [$itemsHtml, $paginationHtml] = pbRenderLoopGridItems($container, 0, [], null, $containerId);

        return response()->json(['itemsHtml' => $itemsHtml, 'paginationHtml' => $paginationHtml]);
    }

    /**
     * نتایج زنده‌ی ویجت «جستجو» (search-bar) — مسیر عمومی سایت و کانواس. فقط تنظیمات امضاشده‌ی خود ویجت (پارامتر t،
     * Support\SearchWidget::token) اجرا می‌شود؛ توکن دست‌کاری‌شده ⇒ ۴۰۳. q = عبارت، page = صفحه‌ی نتایج داخل کشو،
     * bp = d|t|m (اندازه‌ی صفحه‌ی بازدیدکننده ⇒ «آیتم‌ها»ی همان اندازه).
     *
     * @return JsonResponse {html, total, pages}
     */
    public function searchResults(Request $request): JsonResponse
    {
        $settings = \Modules\ArtMentor\Support\SearchWidget::decode((string) $request->query('t', ''));
        if ($settings === null) {
            return response()->json(['html' => '', 'total' => 0, 'pages' => 0], 403);
        }

        view('artmentor::partials._render_functions')->render();

        $bp = in_array($request->query('bp'), ['d', 't', 'm'], true) ? (string) $request->query('bp') : 'd';
        $out = \Modules\ArtMentor\Support\SearchWidget::results($settings, (string) $request->query('q', ''), max(1, (int) $request->query('page', 1)), $bp);

        return response()->json($out)->header('Cache-Control', 'no-store');
    }

    /**
     * لیست فایل‌های رسانه برای media picker در builder
     * پارامتر type: image | video | all (پیش‌فرض: image)
     */
    public function mediaFiles(Request $request): JsonResponse
    {
        $type  = $request->get('type', 'image');
        $disk  = Storage::disk('public');

        $imageExts = 'jpg|jpeg|png|gif|webp|svg|bmp';
        $videoExts = 'mp4|webm|ogg|mov|avi|mkv';

        $pattern = match ($type) {
            'video' => "/\.({$videoExts})$/i",
            'all'   => "/\.({$imageExts}|{$videoExts})$/i",
            default => "/\.({$imageExts})$/i",
        };

        $files = collect($disk->allFiles('uploads'))
            ->filter(fn ($p) => ! preg_match('/_(thumb|medium)\.[a-z]+$/i', basename($p)))
            ->filter(fn ($p) => preg_match($pattern, $p))
            ->map(fn ($p) => [
                'url'  => $disk->url($p),
                'name' => basename($p),
                'type' => preg_match("/\.({$videoExts})$/i", $p) ? 'video' : 'image',
                'ts'   => $disk->lastModified($p),
            ])
            ->sortByDesc('ts')
            ->values()
            ->map(fn ($f) => ['url' => $f['url'], 'name' => $f['name'], 'type' => $f['type']]);

        return response()->json($files);
    }

    /**
     * آپلود فایل (تصویر یا ویدیو) به media library از builder media picker
     */
    public function mediaUpload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:102400|mimes:jpg,jpeg,png,gif,webp,svg,mp4,webm,ogg,mov',
        ]);

        $file     = $request->file('file');
        $ext      = strtolower($file->getClientOriginalExtension());
        $filename = now()->format('Ymd_His') . '_' . Str::uuid() . '.' . $ext;
        $path     = $file->storeAs('uploads/builder', $filename, 'public');

        return response()->json([
            'success' => true,
            'url'     => Storage::disk('public')->url($path),
            'name'    => $filename,
        ]);
    }

    /**
     * سرو فایل رسانه با پشتیبانی واقعی از HTTP Range requests.
     *
     * ریشه‌ی نیاز: `php artisan serve` (دقیقاً همون سروری که این پروژه
     * برای dev استفاده می‌کنه) برای فایل‌های استاتیک (از جمله همون‌هایی
     * که از طریق symlink `public/storage` سرو می‌شن) اصلاً به هدر
     * `Range` پاسخ نمی‌ده — همیشه کل فایل رو با ۲۰۰ برمی‌گردونه، حتی
     * وقتی مرورگر صریحاً یک بازه‌ی مشخص خواسته (تأیید شده مستقیم با
     * `curl -H "Range: bytes=0-1023"`: پاسخ همچنان ۲۰۰ با کل حجم فایل
     * بود، نه ۲۰۶ با یک تکه). اکثر مرورگرها (خصوصاً Chrome) برای پخش
     * `<video>` — حتی بدون seek — یک درخواست Range اولیه می‌فرستن و
     * بدون پاسخ درست بهش، پخش اصلاً شروع نمی‌شه؛ این یک محدودیت خودِ
     * `php -S` است (زیرساخت واقعی `php artisan serve`)، نه یک باگ
     * اپلیکیشن — در production (Apache/LiteSpeed واقعی طبق مستندات
     * پروژه) این محدودیت اصلاً وجود نداره. راه‌حل: به‌جای تکیه به سرو
     * استاتیک خودِ سرور dev، از `response()->file()` (که در واقع یک
     * Symfony `BinaryFileResponse` است و خودش، مستقل از سروِ زیرینش،
     * طبق RFC 7233 به هدر Range پاسخ صحیح ۲۰۶ می‌ده) استفاده می‌کنیم —
     * فقط برای ویجت ویدیو (رندرر PHP، از طریق `pbMediaStreamUrl()` در
     * _render_functions.blade.php) به این مسیر جدید هدایت می‌شه؛ تصاویر
     * (که نیازی به Range ندارن) همچنان از همون مسیر مستقیم symlink سرو
     * می‌شن — تغییری در جای دیگه لازم نبود.
     */
    public function mediaStream(string $path): BinaryFileResponse
    {
        // امنیت: جلوگیری از path traversal — مسیر نهایی باید واقعاً زیر
        // storage/app/public بمونه، نه بیرونش (مثلاً از طریق ../../).
        $safePath = ltrim(str_replace(["\0"], '', $path), '/');
        $fullPath = storage_path('app/public/' . $safePath);
        $realFull = realpath($fullPath);
        $realRoot = realpath(storage_path('app/public'));

        abort_unless($realFull && $realRoot && str_starts_with($realFull, $realRoot), 404);
        abort_unless(is_file($realFull), 404);

        return response()->file($realFull);
    }

    /**
     * آپلود فایل (تصویر یا ویدیو) برای page builder
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:102400|mimes:jpg,jpeg,png,gif,webp,svg,mp4,webm,ogg,mov',
        ]);

        $file = $request->file('file');
        $type = in_array($file->getClientOriginalExtension(), ['mp4', 'webm', 'ogg', 'mov']) ? 'video' : 'image';
        $folder = 'uploads/builder/' . $type . 's';

        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path($folder), $filename);

        return response()->json([
            'success' => true,
            'url' => asset($folder . '/' . $filename),
        ]);
    }

    /**
     * `layout.width.value` یک کانتینر را به عدد تبدیل می‌کند — مقدار گم‌شده
     * یا رشته‌ی غیرعددی (مثل 'auto') هر دو به صفر می‌افتند (رفتار قبلی
     * `?? 0` برای کلید گم‌شده حفظ شده؛ فقط رشته‌ی غیرعددی هم دیگر TypeError
     * واقعی روی array_sum/تقسیم پرت نمی‌کند).
     */
    private static function widthNumber(array $c): float
    {
        $value = $c['layout']['width']['value'] ?? 0;

        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * نرمال‌سازی بازگشتی عرض ستون‌ها — مجموع ۱۰۰٪، دقت ۲ رقم اعشار، فقط واحد %
     */
    private function normalizeWidths(array $containers): array
    {
        foreach ($containers as &$container) {
            if (!empty($container['children']) && ($container['layout']['direction'] ?? '') === 'row') {
                $children = &$container['children'];
                // Widgets have no 'layout' key at all (they use content/style
                // instead — a completely different shape than containers).
                // The old filter here checked
                // ($c['layout']['width']['unit'] ?? '%') === '%' — for a
                // widget, that missing-key chain safely evaluates to the
                // '%' fallback, which then WRONGLY matched, pulling the
                // widget into $rowChildren as if it were a percentage-width
                // sibling column. The loop below hit the exact same missing
                // key again but WITHOUT a ?? fallback that time
                // ($child['layout']['width']['value'] / $total), throwing
                // "Undefined array key" — escalated to a fatal 500 by this
                // app's error handler — on save, for any row that has a
                // widget as a direct child (a completely normal, common
                // page structure). Explicitly excluding widgets up front
                // fixes the real bug (widgets were never supposed to be
                // width-normalized here); the ?? added below is defense in
                // depth, not the actual fix.
                $rowChildren = array_filter(
                    $children,
                    fn ($c) => ($c['type'] ?? 'container') !== 'widget'
                        && ($c['layout']['width']['unit'] ?? '%') === '%'
                );
                // عرض ذخیره‌شده گاهی یک رشته‌ی غیرعددی مثل 'auto' است (داده‌ی
                // قدیمی/دستی، نه چیزی که پنل فعلی می‌سازه)؛ array_sum روی چنین
                // مقداری در PHP 8 به‌جای warning خطای TypeError واقعی («Addition
                // is not supported on type string») پرت می‌کنه ⇒ ۵۰۰ روی هر
                // ذخیره‌ای که این داده رو داشته باشه (نمونه‌ی واقعی: پاورقی
                // الفانتا‌شاپ). self::widthNumber() دقیقاً همون معنای قبلی
                // `?? 0` رو برای مقدار گم‌شده حفظ می‌کنه، فقط برای رشته‌ی
                // غیرعددی هم همون صفر رو برمی‌گردونه.
                $total = array_sum(array_map(fn ($c) => self::widthNumber($c), $rowChildren));

                if ($total > 0 && abs($total - 100) > 0.5) {
                    foreach ($children as &$child) {
                        if (($child['type'] ?? 'container') !== 'widget'
                            && ($child['layout']['width']['unit'] ?? '%') === '%') {
                            $child['layout']['width']['value'] = round(
                                (self::widthNumber($child) / $total) * 100,
                                2
                            );
                        }
                    }
                    unset($child);
                }
            }

            if (!empty($container['children'])) {
                $container['children'] = $this->normalizeWidths($container['children']);
            }
        }

        return $containers;
    }
}
