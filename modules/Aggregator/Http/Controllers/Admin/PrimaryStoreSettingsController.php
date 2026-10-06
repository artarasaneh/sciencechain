<?php

namespace Modules\Aggregator\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggSite;

/**
 * فاز ۴، بخش ۲.B — ویرایش site_name/site_url فروشگاه اصلی. چون فروشگاه اصلی
 * هیچ کاربر فروشنده‌ای ندارد (connection_type=manual)، صفحه تنظیمات سایت
 * فروشنده (که وجود ندارد) این‌جا کاربردی نیست — این صفحه مستقل و فقط-ادمین
 * است. فقط فیلدهایی که واقعاً روی agg_sites وجود دارند و برای یک رکورد
 * manual معنا دارند ویرایش می‌شوند (نه site_id/secret_key_hash که برای
 * سایت‌های manual اصلاً null هستند و نه status/connection_type که تغییرشان
 * خارج از دامنه این فاز است).
 */
class PrimaryStoreSettingsController extends Controller
{
    public function edit(): View
    {
        return view('aggregator::admin.primary-store.settings', [
            'site' => $this->primaryStore(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $site = $this->primaryStore();

        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:150'],
            'site_url'  => ['required', 'url', 'max:255'],
        ]);

        $site->update($data);

        return redirect()
            ->route('admin.aggregator.primary-store.settings.edit')
            ->with('success', 'تنظیمات فروشگاه اصلی به‌روزرسانی شد.');
    }

    private function primaryStore(): AggSite
    {
        return AggSite::where('is_primary_store', true)->firstOrFail();
    }
}
