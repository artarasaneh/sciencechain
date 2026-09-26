<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuItemsRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Models\ProductTag;

class MenuController extends Controller
{
    /**
     * برچسب فارسی مکان‌های شناخته‌شده — برای نمایش در پنل «فهرست‌ها»ی
     * سفارشی‌سازی بوت‌استرپ. مکان‌هایی که کاربر خودش دستی می‌سازه (خارج
     * از این لیست) با همون کلید خام نمایش داده می‌شن.
     *
     * @var array<string, string>
     */
    public const LOCATION_LABELS = [
        'main_menu'   => 'منوی اصلی',
        'header'      => 'هدر',
        'footer'      => 'پاورقی',
        'mobile_menu' => 'منوی موبایل',
    ];

    public function __construct(private readonly MenuService $menuService)
    {
    }

    /**
     * لیست منوها
     */
    public function index(): View
    {
        $menus = Menu::orderBy('name')->get();

        return view('admin.menus.index', compact('menus'));
    }

    /**
     * فرم ساخت منوی جدید
     */
    public function create(): View
    {
        $knownLocations = $this->knownLocations();

        return view('admin.menus.create', compact('knownLocations'));
    }

    /**
     * ذخیره منوی جدید
     */
    public function store(StoreMenuRequest $request): RedirectResponse|JsonResponse
    {
        $menu = Menu::create([
            'name'     => $request->validated()['name'],
            'location' => $request->validated()['location'],
            'items'    => [],
        ]);

        $this->menuService->clearCache($menu->location);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'menu' => $menu]);
        }

        return redirect()->route('admin.menus.edit', $menu)
            ->with('success', 'منو با موفقیت ایجاد شد. حالا آیتم‌های آن را اضافه کنید.');
    }

    /**
     * فرم ویرایش منو + مدیریت آیتم‌ها
     */
    public function edit(Menu $menu): View
    {
        $knownLocations = $this->knownLocations();
        $routeOptions   = $this->routeOptions();
        $categoryOptions = $this->categoryOptions();

        return view('admin.menus.edit', compact('menu', 'knownLocations', 'routeOptions', 'categoryOptions'));
    }

    /**
     * دیتای اولیه‌ی پنل «فهرست‌ها»ی سفارشی‌سازی بوت‌استرپ — لیست کامل
     * منوها + وضعیت هر مکان شناخته‌شده (منوی فعلاً اختصاص‌یافته، اگه
     * باشه). چون در این سیستم هر منو فقط یک `location` داره (ستون
     * unique)، هر مکان حداکثر یک منو داره — نه چندتا.
     */
    public function panelData(): JsonResponse
    {
        $menus = Menu::orderBy('name')->get(['id', 'name', 'location', 'items'])
            ->map(fn (Menu $menu) => [
                'id' => $menu->id,
                'name' => $menu->name,
                'location' => $menu->location,
                'items_count' => count($menu->items ?? []),
            ])
            ->values();

        $locations = collect(self::LOCATION_LABELS)
            ->map(function (string $label, string $key) use ($menus) {
                $assigned = $menus->firstWhere('location', $key);

                return [
                    'key' => $key,
                    'label' => $label,
                    'menu' => $assigned ? ['id' => $assigned['id'], 'name' => $assigned['name']] : null,
                ];
            })
            ->values();

        return response()->json(['menus' => $menus, 'locations' => $locations]);
    }

    /**
     * دیتای کامل یک منو (برای بارگذاری داخل ویرایشگر AJAX پنل سفارشی‌سازی،
     * بدون نیاز به رفرش کامل صفحه). چون route resource با
     * `except(['show'])` ساخته شده، این یک اکشن/route کاملاً جداست.
     */
    public function panelShow(Menu $menu): JsonResponse
    {
        return response()->json([
            'id' => $menu->id,
            'name' => $menu->name,
            'location' => $menu->location,
            'items' => $menu->items ?? [],
            'auto_add_new_pages' => $menu->auto_add_new_pages,
            'routeOptions' => $this->routeOptions(),
            'categoryOptions' => $this->categoryOptions(),
            'tagOptions' => $this->tagOptions(),
            'productCategoryOptions' => $this->productCategoryOptions(),
            'productTagOptions' => $this->productTagOptions(),
        ]);
    }

    /**
     * جستجوی برگه‌های واقعی سایت — برای آکاردئون «برگه‌ها»ی پنجره‌ی
     * «افزودن موارد» به یک آیتم منو (طبق تصمیم صریح کاربر: به‌جای
     * محدودسازی به لینک/روت/دسته‌بندیِ موجود، یک endpoint واقعی جدید
     * برای برگه‌ها اضافه شد).
     */
    public function pagesSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $pages = Page::query()
            ->when($q !== '', fn ($query) => $query->where('title', 'like', '%' . $q . '%'))
            ->orderBy('title')
            ->limit(30)
            ->get(['id', 'title', 'slug'])
            ->map(fn (Page $page) => [
                'id' => $page->id,
                'label' => $page->title,
                'url' => route('page.show', $page->slug),
            ])
            ->values();

        return response()->json($pages);
    }

    /**
     * جستجوی نوشته‌های واقعی منتشرشده‌ی وبلاگ — برای آکاردئون «نوشته‌ها»ی
     * پنجره‌ی «افزودن موارد». عیناً همون الگوی `pagesSearch()`.
     */
    public function postsSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $posts = Post::query()
            ->published()
            ->when($q !== '', fn ($query) => $query->where('title', 'like', '%' . $q . '%'))
            ->orderBy('title')
            ->limit(30)
            ->get(['id', 'title', 'slug'])
            ->map(fn (Post $post) => [
                'id' => $post->id,
                'label' => $post->title,
                'url' => route('blog.show', $post->slug),
            ])
            ->values();

        return response()->json($posts);
    }

    /**
     * جستجوی محصولات واقعی منتشرشده‌ی فروشگاه — برای آکاردئون «محصولات»ی
     * پنجره‌ی «افزودن موارد». ⚠️ عمداً از `Modules\Shop\Models\Product`
     * استفاده می‌شه، نه `App\Models\Product` — دومی یک مدل قدیمی/مرده‌ست
     * که به ستون ناموجود `category_id` رجوع می‌کنه و روی جدول واقعی
     * `products` کار نمی‌کنه (تأیید شده با بررسی مستقیم اسکیمای دیتابیس).
     */
    public function productsSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->published()
            ->when($q !== '', fn ($query) => $query->where('title', 'like', '%' . $q . '%'))
            ->orderBy('title')
            ->limit(30)
            ->get(['id', 'title', 'slug'])
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'label' => $product->title,
                'url' => route('shop.show', $product->slug),
            ])
            ->values();

        return response()->json($products);
    }

    /**
     * بروزرسانی نام/موقعیت منو (آیتم‌ها از مسیر AJAX جداگانه ذخیره می‌شوند)
     */
    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse|JsonResponse
    {
        $oldLocation = $menu->location;

        $menu->update($request->validated());

        $this->menuService->clearCache($oldLocation);
        $this->menuService->clearCache($menu->location);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'menu' => $menu->fresh()]);
        }

        return redirect()->route('admin.menus.edit', $menu)
            ->with('success', 'منو بروزرسانی شد.');
    }

    /**
     * حذف منو
     */
    public function destroy(Menu $menu): RedirectResponse|JsonResponse
    {
        $location = $menu->location;
        $menu->delete();

        $this->menuService->clearCache($location);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('admin.menus.index')
            ->with('success', 'منو حذف شد.');
    }

    /**
     * تغییر «افزودن خودکار برگه‌های رده‌بالا به این فهرست» — یک
     * endpoint سبک و مستقل از `update()` (که برای name/location طراحی
     * شده)، چون این یک فیلد کاملاً واقعیه (نه تزئینی) و نیازی به
     * اعتبارسنجی location/name نداره.
     */
    public function updateAutoAdd(Request $request, Menu $menu): JsonResponse
    {
        $menu->update(['auto_add_new_pages' => (bool) $request->boolean('auto_add_new_pages')]);

        return response()->json(['success' => true, 'auto_add_new_pages' => $menu->fresh()->auto_add_new_pages]);
    }

    /**
     * ذخیره کل درخت آیتم‌های منو (ترتیب + تودرتویی + افزودن/ویرایش/حذف) —
     * یک endpoint واحد چون items در دیتابیس یک ستون JSON است، نه جدول جدا
     */
    public function updateItems(UpdateMenuItemsRequest $request, Menu $menu): JsonResponse
    {
        $menu->update(['items' => $request->sanitizedItems()]);

        $this->menuService->clearCache($menu->location);

        return response()->json(['success' => true, 'items' => $menu->fresh()->items]);
    }

    /**
     * موقعیت‌های شناخته‌شده — همان‌هایی که MenuSeeder می‌سازد + هرچه از قبل در DB هست
     *
     * @return array<int, string>
     */
    private function knownLocations(): array
    {
        return collect(array_keys(self::LOCATION_LABELS))
            ->merge(Menu::pluck('location'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * لیست محدود و امنِ route های داخلیِ بدون پارامتر که در منو قابل انتخاب‌اند
     *
     * @return array<int, array{key: string, label: string, url: string}>
     */
    private function routeOptions(): array
    {
        $candidates = [
            'home'        => 'خانه',
            'blog.index'  => 'وبلاگ',
            'shop.index'  => 'فروشگاه',
            'search'      => 'جستجو',
            'login'       => 'ورود',
            'register'    => 'ثبت‌نام',
        ];

        $options = [];

        foreach ($candidates as $routeName => $label) {
            if (! Route::has($routeName)) {
                continue;
            }

            $options[] = [
                'key'   => $routeName,
                'label' => $label,
                'url'   => route($routeName),
            ];
        }

        return $options;
    }

    /**
     * دسته‌بندی‌های واقعی فعال — برای آکاردئون «دسته‌بندی‌ها»ی پنجره‌ی
     * «افزودن موارد». استخراج‌شده از منطق تکراری `edit()`/`panelShow()`.
     *
     * @return array<int, array{label: string, url: string}>
     */
    private function categoryOptions(): array
    {
        return Category::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Category $category) => [
                'label' => $category->full_path,
                'url'   => route('category.show', $category->slug),
            ])
            ->values()
            ->all();
    }

    /**
     * برچسب‌های واقعی وبلاگ — برای آکاردئون «برچسب‌ها»ی پنجره‌ی «افزودن
     * موارد». مدل `Tag` ستون فعال/غیرفعال نداره، پس همه‌ی ردیف‌ها لیست
     * می‌شن (بدون scope خاصی، برخلاف Category/Product/ProductCategory).
     *
     * @return array<int, array{label: string, url: string}>
     */
    private function tagOptions(): array
    {
        return Tag::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Tag $tag) => [
                'label' => $tag->name,
                'url'   => route('tag.show', $tag->slug),
            ])
            ->values()
            ->all();
    }

    /**
     * دسته‌بندی‌های واقعی فعالِ فروشگاه — برای آکاردئون «دسته‌بندی
     * محصولات». برخلاف دسته‌بندی وبلاگ، هیچ route اختصاصیِ «نمایش یک
     * دسته» برای فروشگاه وجود نداره — لینک واقعیِ موجود همون
     * `shop.index` با کوئری‌استرینگ `category` است (دقیقاً همونی که
     * `ShopController::index()` واقعاً می‌خونه).
     *
     * @return array<int, array{label: string, url: string}>
     */
    private function productCategoryOptions(): array
    {
        return ProductCategory::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (ProductCategory $category) => [
                'label' => $category->name,
                'url'   => route('shop.index', ['category' => $category->slug]),
            ])
            ->values()
            ->all();
    }

    /**
     * برچسب‌های واقعیِ محصولات — برای آکاردئون «برچسب‌های محصولات».
     * ⚠️ محدودیت واقعی: هیچ route ای برای «نمایش محصولات یک برچسب خاص»
     * وجود نداره (نه در ماژول Shop نه جای دیگه) — `ShopController::index()`
     * فقط `category` رو به‌عنوان فیلتر می‌خونه، نه `tag`. تا وقتی این
     * فیلتر واقعاً پیاده نشه، لینک این آیتم‌ها به صفحه‌ی عمومیِ فروشگاه
     * (`shop.index`, بدون فیلتر) اشاره می‌کنه — نه یک URL جعلی/نامعتبر.
     *
     * @return array<int, array{label: string, url: string}>
     */
    private function productTagOptions(): array
    {
        return ProductTag::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (ProductTag $tag) => [
                'label' => $tag->name,
                'url'   => route('shop.index'),
            ])
            ->values()
            ->all();
    }
}
