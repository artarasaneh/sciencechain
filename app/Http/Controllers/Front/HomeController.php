<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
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

        [
            $bestSellingProducts,
            $mostViewedProducts,
            $onSaleProducts,
        ] = $this->getFeaturedProductGroups();

        $activeFlashSale = $this->getActiveFlashSale();

        return view('frontend.home', compact(
            'latestPosts', 'popularPosts', 'topCategories', 'shopCategories',
            'bestSellingProducts', 'mostViewedProducts', 'onSaleProducts',
            'activeFlashSale'
        ));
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
