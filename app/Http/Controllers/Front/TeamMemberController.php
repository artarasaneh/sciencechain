<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use Artesaos\SEOTools\Facades\OpenGraph;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\View\View;

/**
 * صفحه‌ی عضو تیم — /teams/{slug}.
 */
class TeamMemberController extends Controller
{
    /**
     * نمایش عضو + متای سئو (عنوان/توضیحات سئو، canonical، OG و ایندکس/نوایندکس انتخابی مدیر).
     *
     * @param  string  $slug
     * @return View
     */
    public function show(string $slug): View
    {
        abort_unless(view()->exists('frontend.team.show'), 404);
        $member = TeamMember::published()->where('slug', $slug)->firstOrFail();

        $title = trim((string) $member->seo_title) ?: $member->name;
        $description = trim((string) $member->seo_description)
            ?: trim(mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($member->description ?: $member->content)))), 0, 160));
        $url = route('teams.show', $member->slug);
        SEOMeta::setTitle($title);
        if ($description !== '') {
            SEOMeta::setDescription($description);
            OpenGraph::setDescription($description);
        }
        SEOMeta::setCanonical($url);
        if ($member->noindex) {
            SEOMeta::setRobots('noindex, follow');
        }
        OpenGraph::setTitle($title);
        OpenGraph::setUrl($url);
        OpenGraph::setType('profile');
        if ($photo = $member->photoUrl()) {
            OpenGraph::addImage(str_starts_with($photo, '/') && ! str_starts_with($photo, '//') ? url($photo) : $photo);
        }

        return view('frontend.team.show', ['member' => $member, 'pageTitle' => $title]);
    }
}
