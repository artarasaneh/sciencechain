<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Theme;
use App\Services\ThemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ThemeController extends Controller
{
    public function __construct(private ThemeService $themeService) {}

    /**
     * لیست تمام قالب‌ها
     */
    public function index(): View
    {
        $themes = Theme::orderByDesc('is_active')->orderBy('name')->get();

        return view('admin.themes.index', compact('themes'));
    }

    /**
     * فعال‌سازی یک قالب
     */
    public function activate(Theme $theme): RedirectResponse
    {
        $this->themeService->activate($theme->slug);

        return redirect()
            ->route('admin.themes.index')
            ->with('success', "قالب «{$theme->name}» با موفقیت فعال شد.");
    }
}
