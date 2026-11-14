<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function __construct(private readonly ModuleManager $manager) {}

    /**
     * @return View
     */
    public function index(): View
    {
        $installed  = Module::all()->keyBy('slug');
        $discovered = $this->manager->discover();

        // ترکیب ماژول‌های کشف‌شده با وضعیت فعلی آن‌ها در DB
        $modules = $discovered->map(fn ($manifest) => [
            'manifest'      => $manifest,
            'record'        => $installed->get($manifest['slug']),
            'is_installed'  => $installed->has($manifest['slug']),
            'is_active'     => $installed->get($manifest['slug'])?->isActive() ?? false,
        ]);

        return view('admin.modules.index', compact('modules'));
    }

    /**
     * @return View
     */
    public function show(string $slug): View
    {
        $module   = Module::where('slug', $slug)->firstOrFail();
        $manifest = $this->manager->discover()->firstWhere('slug', $slug);

        return view('admin.modules.show', compact('module', 'manifest'));
    }

    /**
     * @return RedirectResponse
     */
    public function install(string $slug): RedirectResponse
    {
        try {
            $this->manager->install($slug);
            return back()->with('success', 'ماژول با موفقیت نصب شد.');
        } catch (\Throwable $e) {
            return back()->with('error', 'خطا در نصب: ' . $e->getMessage());
        }
    }

    /**
     * @return RedirectResponse
     */
    public function activate(string $slug): RedirectResponse
    {
        try {
            $this->manager->activate($slug);
            return back()->with('success', 'ماژول فعال شد.');
        } catch (\Throwable $e) {
            return back()->with('error', 'خطا: ' . $e->getMessage());
        }
    }

    /**
     * @return RedirectResponse
     */
    public function deactivate(string $slug): RedirectResponse
    {
        try {
            $this->manager->deactivate($slug);
            return back()->with('success', 'ماژول غیرفعال شد.');
        } catch (\Throwable $e) {
            return back()->with('error', 'خطا: ' . $e->getMessage());
        }
    }

    /**
     * به‌روزرسانی ماژول نصب‌شده (بدون از‌بین‌رفتن داده).
     *
     * @return RedirectResponse
     */
    public function refresh(string $slug): RedirectResponse
    {
        try {
            $module = $this->manager->refresh($slug);
            return back()->with('success', 'ماژول به‌روزرسانی شد (نسخه ' . $module->version . ') — هیچ داده‌ای حذف نشد.');
        } catch (\Throwable $e) {
            return back()->with('error', 'خطا در به‌روزرسانی: ' . $e->getMessage());
        }
    }

    /**
     * @return RedirectResponse
     */
    public function uninstall(string $slug): RedirectResponse
    {
        try {
            $this->manager->uninstall($slug);
            return back()->with('success', 'ماژول حذف شد.');
        } catch (\Throwable $e) {
            return back()->with('error', 'خطا: ' . $e->getMessage());
        }
    }
}
