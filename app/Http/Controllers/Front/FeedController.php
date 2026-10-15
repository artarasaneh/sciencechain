<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\SettingService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class FeedController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    /**
     * فید RSS 2.0 برای مشترکین
     * شامل ۲۰ پست آخر منتشرشده
     */
    public function index(): Response
    {
        $posts = Post::published()
            ->with('user:id,name,display_name', 'category:id,name,slug')
            ->select('id', 'title', 'slug', 'excerpt', 'content', 'featured_image', 'published_at', 'user_id', 'category_id')
            ->latest('published_at')
            ->limit(20)
            ->get();

        // قبلاً کلید ناموجود 'site_title' ⇒ عنوان خوراک همیشه APP_NAME بود
        $siteTitle       = site_name();
        $siteDescription = $this->settings->get('site_description', '');
        $siteUrl         = config('app.url');

        $content = view('frontend.feed', compact('posts', 'siteTitle', 'siteDescription', 'siteUrl'))->render();

        return response($content, 200)
            ->header('Content-Type', 'application/rss+xml; charset=utf-8');
    }
}
