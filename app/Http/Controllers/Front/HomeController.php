<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\View\View;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;

class HomeController extends Controller
{
    public function __construct(
        private readonly PostRepositoryInterface $postRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    /**
     * صفحه اصلی سایت
     */
    public function index(): View
    {
        $latestPosts      = $this->postRepository->getPublished(6);
        $popularPosts     = $this->postRepository->getPopular(5);
        $topCategories    = $this->categoryRepository->getWithPostCount()->take(5);
        $shopCategories   = $this->getShopCategories();
        $newsCategories   = $this->getTopPostCategories();

        [
            $bestSellingProducts,
            $mostViewedProducts,
            $onSaleProducts,
        ] = $this->getFeaturedProductGroups();

        $activeFlashSale    = $this->getActiveFlashSale();
        $topRatedProducts   = $this->getTopRatedProducts();

        // چیدمان صفحه‌ی اول: از پنل سفارشی‌سازی قالب (admin/themes/customize)
        // «home-1» همان view اصلی frontend.home است (پیش‌فرض تاریخی، بدون
        // پسوند)؛ هر چیدمان دیگر یک view مجزا به‌همین نام (frontend.home-2 و...) دارد.
        $homeVariant = Setting::get('theme_home_variant', 'home-1');
        $homeView    = ($homeVariant !== 'home-1' && view()->exists("frontend.{$homeVariant}"))
            ? "frontend.{$homeVariant}"
            : 'frontend.home';

        $data = compact(
            'latestPosts', 'popularPosts', 'topCategories', 'shopCategories',
            'bestSellingProducts', 'mostViewedProducts', 'onSaleProducts',
            'activeFlashSale', 'newsCategories', 'topRatedProducts'
        );

        // فقط چیدمان دوم به این دیتای اضافه نیاز دارد (زون‌های دسته‌بندی)
        if ($homeView === 'frontend.home-2') {
            $data['zoneCategories'] = $this->getZoneCategories($shopCategories);
        }

        return view($homeView, $data);
    }

    /**
     * ۳ دسته‌بندی برتر فروشگاه به‌همراه چند محصول واقعی همان دسته — برای
     * بخش‌های «زون» چیدمان دوم صفحه‌ی اول (هر زون: یک دسته + محصولات همان دسته)
     */
    private function getZoneCategories($shopCategories): \Illuminate\Support\Collection
    {
        try {
            return collect($shopCategories)->take(3)->map(function (ProductCategory $category) {
                $category->setRelation(
                    'zoneProducts',
                    Product::with(['mainImage'])
                        ->where('status', 'published')
                        ->whereHas('categories', fn ($q) => $q->where('product_categories.id', $category->id))
                        ->limit(6)
                        ->get()
                );

                return $category;
            })->values();
        } catch (\Throwable) {
            return collect();
        }
    }

    /** سه گروه محصول ویژه برای تب‌های صفحه اصلی */
    private function getFeaturedProductGroups(): array
    {
        try {
            $base = fn () => Product::with(['mainImage'])->where('status', 'published');

            $bestSelling = (clone $base())
                ->bestSelling()
                ->limit(10)
                ->get();

            $mostViewed = (clone $base())
                ->mostViewed()
                ->limit(10)
                ->get();

            $onSale = (clone $base())
                ->onSale()
                ->orderByDesc('id')
                ->limit(10)
                ->get();

            return [$bestSelling, $mostViewed, $onSale];
        } catch (\Throwable) {
            return [collect(), collect(), collect()];
        }
    }

    /** حراج ویژه فعال از ماژول FlashSale */
    private function getActiveFlashSale(): ?\Modules\FlashSale\Models\FlashSale
    {
        try {
            if (! \Modules\FlashSale\Models\FlashSale::isModuleInstalled()) {
                return null;
            }

            return \Modules\FlashSale\Models\FlashSale::currentlyActive()
                ->with(['items' => fn ($q) => $q->with('product.mainImage')])
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /** سه محصول با بالاترین امتیاز نظرات تأییدشده */
    private function getTopRatedProducts(): \Illuminate\Database\Eloquent\Collection
    {
        try {
            return Product::with(['mainImage'])
                ->where('status', 'published')
                ->topRated()
                ->limit(3)
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    /** سه دسته‌بندی پربار مقالات (بیشترین پست) برای تب‌های Latest News */
    private function getTopPostCategories(): \Illuminate\Support\Collection
    {
        try {
            $categories = $this->categoryRepository->getWithPostCount()
                ->sortByDesc('posts_count')
                ->take(3)
                ->values();

            if ($categories->isEmpty()) {
                return collect();
            }

            $categoryIds = $categories->pluck('id')->all();

            $allPosts = \App\Models\Post::with(['category', 'user'])
                ->published()
                ->whereIn('category_id', $categoryIds)
                ->latest('published_at')
                ->limit(30)
                ->get()
                ->groupBy('category_id');

            $categories->each(function ($category) use ($allPosts) {
                $category->setRelation(
                    'latestPosts',
                    $allPosts->get($category->id, collect())->take(6)
                );
            });

            return $categories;
        } catch (\Throwable) {
            return collect();
        }
    }

    /** دسته‌بندی‌های فعال فروشگاه به همراه زیرمجموعه‌ها */
    private function getShopCategories()
    {
        try {
            return ProductCategory::with(['children' => fn($q) => $q->active()->ordered()])
                ->active()->roots()->ordered()->get();
        } catch (\Throwable) {
            return collect();
        }
    }
}
