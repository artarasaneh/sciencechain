<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * مدیریت «تیم» — ایجاد/ویرایش/حذف اعضا (صفحه‌ی هر عضو: /teams/{slug}).
 */
class TeamMemberController extends Controller
{
    /**
     * لیست اعضا.
     *
     * @return View
     */
    public function index(): View
    {
        return view('admin.team.index', ['members' => TeamMember::ordered()->paginate(30)]);
    }

    /**
     * فرم ایجاد.
     *
     * @return View
     */
    public function create(): View
    {
        return view('admin.team.form', ['member' => new TeamMember(['status' => 'published', 'noindex' => false])]);
    }

    /**
     * ذخیره‌ی عضو جدید.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $member = TeamMember::create($this->data($request, new TeamMember()));

        $editRoute = $request->routeIs('admin.academy.instructors.*')
            ? 'admin.academy.instructors.edit' : 'admin.teams.edit';

        return redirect()->route($editRoute, $member)->with('success', 'پروفایل ایجاد شد.');
    }

    /**
     * فرم ویرایش.
     *
     * @param  TeamMember  $team
     * @return View
     */
    public function edit(TeamMember $team): View
    {
        return view('admin.team.form', ['member' => $team]);
    }

    /**
     * ذخیره‌ی ویرایش.
     *
     * @param  Request  $request
     * @param  TeamMember  $team
     * @return RedirectResponse
     */
    public function update(Request $request, TeamMember $team): RedirectResponse
    {
        $team->update($this->data($request, $team));

        return back()->with('success', 'عضو تیم ذخیره شد.');
    }

    /**
     * حذف.
     *
     * @param  TeamMember  $team
     * @return RedirectResponse
     */
    public function destroy(TeamMember $team): RedirectResponse
    {
        if ($team->photo && str_starts_with($team->photo, 'team/')) {
            Storage::disk('public')->delete($team->photo); // فقط تصویری که همین فرم بارگذاری کرده
        }
        $team->delete();

        return redirect()->route('admin.teams.index')->with('success', 'عضو تیم حذف شد.');
    }

    /**
     * اعتبارسنجی و آماده‌سازی داده‌ی ذخیره.
     *
     * @param  Request  $request
     * @param  TeamMember  $member
     * @return array<string,mixed>
     */
    private function data(Request $request, TeamMember $member): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:team_members,slug,' . ($member->id ?? 'NULL')],
            'position' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'], // معرفی پروفایل — متن بلند مجاز
            'short_bio' => ['nullable', 'string', 'max:300'],
            'user_email' => ['nullable', 'email', 'max:255'],
            'content' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'socials' => ['nullable', 'array'],
            'socials.*' => ['nullable', 'url', 'max:255'],
            'status' => ['required', 'in:draft,published'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:400'],
            'robots' => ['required', 'in:index,noindex'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ], [
            'photo.uploaded' => 'بارگذاری تصویر ناموفق بود؛ حداکثر حجم مجاز ۲ مگابایت است.',
            'photo.max' => 'حجم تصویر نباید بیشتر از ۲ مگابایت باشد.',
            'photo.image' => 'فایل انتخاب‌شده تصویر معتبر نیست (JPG/PNG/GIF/WebP).',
        ]);
        $slug = trim((string) ($v['slug'] ?? ''));
        $slug = $slug !== '' ? (Str::slug($slug, '-', null) ?: $slug) : (Str::slug($v['name'], '-', null) ?: 'member-' . time());
        $data = [
            'name' => $v['name'], 'slug' => $slug, 'position' => $v['position'] ?? null, 'description' => $v['description'] ?? null, 'short_bio' => $v['short_bio'] ?? null,
            'user_email' => isset($v['user_email']) ? mb_strtolower(trim($v['user_email'])) : null,
            'content' => $v['content'] ?? null, 'phone' => $v['phone'] ?? null, 'email' => $v['email'] ?? null,
            'address' => $v['address'] ?? null, 'location' => $v['location'] ?? null, 'website' => $v['website'] ?? null,
            'socials' => array_filter(array_intersect_key($v['socials'] ?? [], TeamMember::SOCIALS)) ?: null,
            'status' => $v['status'], 'sort_order' => (int) ($v['sort_order'] ?? 0),
            'seo_title' => $v['seo_title'] ?? null, 'seo_description' => $v['seo_description'] ?? null,
            'noindex' => $v['robots'] === 'noindex',
        ];
        if ($request->hasFile('photo')) {
            if ($member->photo && str_starts_with($member->photo, 'team/')) {
                Storage::disk('public')->delete($member->photo);
            }
            $data['photo'] = $request->file('photo')->store('team', 'public');
        }

        return $data;
    }
}
