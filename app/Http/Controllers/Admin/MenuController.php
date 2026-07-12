<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuItemsRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class MenuController extends Controller
{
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
    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $menu = Menu::create([
            'name'     => $request->validated()['name'],
            'location' => $request->validated()['location'],
            'items'    => [],
        ]);

        $this->menuService->clearCache($menu->location);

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
        $categoryOptions = Category::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Category $category) => [
                'label' => $category->full_path,
                'url'   => route('category.show', $category->slug),
            ])
            ->values();

        return view('admin.menus.edit', compact('menu', 'knownLocations', 'routeOptions', 'categoryOptions'));
    }

    /**
     * بروزرسانی نام/موقعیت منو (آیتم‌ها از مسیر AJAX جداگانه ذخیره می‌شوند)
     */
    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $oldLocation = $menu->location;

        $menu->update($request->validated());

        $this->menuService->clearCache($oldLocation);
        $this->menuService->clearCache($menu->location);

        return redirect()->route('admin.menus.edit', $menu)
            ->with('success', 'منو بروزرسانی شد.');
    }

    /**
     * حذف منو
     */
    public function destroy(Menu $menu): RedirectResponse
    {
        $location = $menu->location;
        $menu->delete();

        $this->menuService->clearCache($location);

        return redirect()->route('admin.menus.index')
            ->with('success', 'منو حذف شد.');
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
        return collect(['main_menu', 'header', 'footer'])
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
}
