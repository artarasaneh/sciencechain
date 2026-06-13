<?php

namespace App\Http\Controllers\Api\Builder;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Response;

class PageRenderController extends Controller
{
    /**
     * رندر صفحه منتشرشده به‌عنوان HTML
     */
    public function show(string $slug): Response|\Illuminate\Http\RedirectResponse
    {
        $page = Page::with(['sections.elements'])
            ->where('slug', $slug)
            ->published()
            ->firstOrFail();

        return response()->view('frontend.page-builder.render', compact('page'));
    }
}
