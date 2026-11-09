<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Tag;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\View\View;

class TagController extends Controller
{
    /**
     * نمایش پست‌های یک تگ با slug. ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر، یکسان‌سازی): «تعداد پست‌ها در هر صفحه»
     * هم مثل /blog از تنظیمات «وبلاگ ‹ تنظیمات بایگانی» می‌آید (قبلاً ۱۲ کدشده بود).
     */
    public function show(string $slug): View
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        $posts = Post::with(['user:id,name,display_name', 'category:id,name,slug'])
            ->published()
            ->whereHas('tags', fn ($q) => $q->where('tags.id', $tag->id))
            ->latest('published_at')
            ->paginate(\App\Support\BlogArchiveSettings::postsPerPage());

        SEOMeta::setTitle("برچسب: {$tag->name}");
        SEOMeta::setDescription("مطالب با برچسب {$tag->name}");
        \App\Support\ArchiveSeo::apply($posts, $tag->name);
        \App\Support\SeoContext::set('tag', ['term' => $tag->name, 'title' => $tag->name]); // canonical/prev/next/«صفحه N» — سئو فاز ۲

        return view('frontend.tag.show', compact('tag', 'posts'));
    }
}
