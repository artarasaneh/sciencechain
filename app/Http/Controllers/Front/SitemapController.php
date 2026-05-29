<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * تولید sitemap.xml برای موتورهای جستجو
     * شامل پست‌ها، دسته‌بندی‌ها، تگ‌ها و صفحات استاتیک
     */
    public function index(): Response
    {
        $posts = Post::published()
            ->select('slug', 'updated_at', 'published_at', 'is_featured')
            ->latest('published_at')
            ->get();

        $categories = Category::active()
            ->select('slug', 'updated_at')
            ->orderBy('order_column')
            ->get();

        $tags = Tag::withCount('posts')
            ->having('posts_count', '>', 0)
            ->select('slug', 'updated_at')
            ->get();

        $pages = Page::published()
            ->select('slug', 'updated_at')
            ->orderBy('order_column')
            ->get();

        $content = view('frontend.sitemap', compact('posts', 'categories', 'tags', 'pages'))->render();

        return response($content, 200)
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
