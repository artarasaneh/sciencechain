<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * نمایش صفحه — اگر config builder دارد builder.render را رندر می‌کند
     */
    public function show(string $slug): View
    {
        $page = Page::where('slug', $slug)->firstOrFail();

        // صفحات page builder — نیازی به published ندارند (preview هم کار کند)
        if (!empty($page->config['containers'])) {
            return view('builder.render', compact('page'));
        }

        // صفحات استاتیک — باید published باشند
        abort_unless($page->status === 'published', 404);

        $title       = $page->meta_title       ?: $page->title;
        $description = $page->meta_description ?: strip_tags(mb_substr($page->content ?? '', 0, 160));

        SEOMeta::setTitle($title);
        SEOMeta::setDescription($description);
        SEOMeta::setCanonical(route('page.show', $page->slug));

        return view('frontend.page.show', compact('page'));
    }
}
