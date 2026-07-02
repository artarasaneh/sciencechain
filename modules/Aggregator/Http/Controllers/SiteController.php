<?php

namespace Modules\Aggregator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Services\AggregatorSiteService;

/**
 * پنل فروشنده — معرفی سایت جدید و چرخش کلید مخفی.
 * از سیستم auth موجود پروژه (session guard) استفاده می‌کند؛ auth جدیدی ساخته نشده.
 */
class SiteController extends Controller
{
    public function __construct(private readonly AggregatorSiteService $siteService)
    {
    }

    /** لیست سایت‌های معرفی‌شده توسط کاربر جاری */
    public function index(Request $request): View
    {
        $sites = AggSite::where('user_id', $request->user()->id)->latest()->get();

        return view('aggregator::seller.sites.index', compact('sites'));
    }

    public function create(): View
    {
        return view('aggregator::seller.sites.create');
    }

    /** معرفی سایت جدید — کلید مخفی فقط همین یک‌بار نمایش داده می‌شود */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'site_name' => 'required|string|max:150',
            'site_url'  => 'required|url|max:255',
        ]);

        $result = $this->siteService->registerSite(
            $request->user(),
            $validated['site_name'],
            $validated['site_url'],
        );

        if ($request->wantsJson()) {
            return response()->json([
                'site_id'    => $result['site']->site_id,
                'secret_key' => $result['secret_key'],
                'status'     => $result['site']->status,
            ], 201);
        }

        return redirect()->route('aggregator.sites.index')
            ->with('secret_key', $result['secret_key'])
            ->with('success', 'سایت با موفقیت معرفی شد. کلید مخفی را همین حالا کپی کنید — دیگر نمایش داده نمی‌شود.');
    }

    /** چرخش کلید مخفی — کلید قبلی بلافاصله باطل می‌شود */
    public function regenerateKey(Request $request, AggSite $site): RedirectResponse|JsonResponse
    {
        abort_unless($site->user_id === $request->user()->id, 403);

        $secretKey = $this->siteService->regenerateSecretKey($site);

        if ($request->wantsJson()) {
            return response()->json(['secret_key' => $secretKey]);
        }

        return redirect()->route('aggregator.sites.index')
            ->with('secret_key', $secretKey)
            ->with('success', 'کلید مخفی جدید صادر شد. کلید قبلی دیگر معتبر نیست.');
    }
}
