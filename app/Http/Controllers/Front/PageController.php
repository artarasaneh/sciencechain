<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * نمایش صفحه استاتیک با slug
     */
    public function show(string $slug): View
    {
        $page = Page::published()->where('slug', $slug)->firstOrFail();

        $title       = $page->meta_title       ?: $page->title;
        $description = $page->meta_description ?: strip_tags(mb_substr($page->content, 0, 160));

        SEOMeta::setTitle($title);
        SEOMeta::setDescription($description);
        SEOMeta::setCanonical(route('page.show', $page->slug));

        return view('frontend.page.show', compact('page'));
    }
}
