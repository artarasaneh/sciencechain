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
     * نمایش پست‌های یک تگ با slug
     */
    public function show(string $slug): View
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        $posts = Post::with(['user:id,name,display_name', 'category:id,name,slug'])
            ->published()
            ->whereHas('tags', fn ($q) => $q->where('tags.id', $tag->id))
            ->latest('published_at')
            ->paginate(12);

        SEOMeta::setTitle("برچسب: {$tag->name}");
        SEOMeta::setDescription("مطالب با برچسب {$tag->name}");

        return view('frontend.tag.show', compact('tag', 'posts'));
    }
}
