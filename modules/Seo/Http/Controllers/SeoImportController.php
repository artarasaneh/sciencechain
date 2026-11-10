<?php

namespace Modules\Seo\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Seo\Support\WordPressImporter;

/**
 * «سئو ‹ درون‌ریزی از وردپرس» (ماژول سئو فاز ۴d): بارگذاری WXR ⇒ پیش‌نمایش ⇒ اعمال. نتیجه‌ی خوانده‌شده تا «اعمال» در
 * storage/app/seo-import/{token}.json نگه داشته می‌شود (نه سشن — ممکن است بزرگ باشد) و بعد از اعمال حذف می‌شود.
 */
class SeoImportController extends Controller
{
    private const DIR = 'seo-import';

    /**
     * فرم بارگذاری.
     *
     * @return View
     */
    public function index(): View
    {
        return view('seo::import', ['rows' => null, 'token' => null]);
    }

    /**
     * خواندن فایل و نمایش پیش‌نمایش (هنوز چیزی تغییر نمی‌کند).
     *
     * @param  Request  $request
     * @return View|RedirectResponse
     */
    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:51200', 'mimetypes:text/xml,application/xml,text/plain', 'extensions:xml']],
            ['file.required' => 'فایل خروجی وردپرس (.xml) را انتخاب کنید.', 'file.max' => 'حداکثر حجم فایل ۵۰ مگابایت است.',
                'file.mimetypes' => 'فقط فایل XML خروجی وردپرس.', 'file.extensions' => 'فقط فایل XML خروجی وردپرس.']);
        try {
            $items = WordPressImporter::parse($request->file('file')->getRealPath());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        $token = (string) Str::uuid();
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        // پیش‌نمایش‌های رهاشده‌ی قدیمی‌تر از یک روز پاک شوند
        foreach ($disk->files(self::DIR) as $old) {
            if ($disk->lastModified($old) < now()->subDay()->getTimestamp()) {
                $disk->delete($old);
            }
        }
        $disk->put(self::DIR . '/' . $token . '.json', json_encode($items, JSON_UNESCAPED_UNICODE));

        return view('seo::import', ['rows' => WordPressImporter::plan($items), 'token' => $token]);
    }

    /**
     * اعمال پیش‌نمایش تأییدشده.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function apply(Request $request): RedirectResponse
    {
        $token = (string) $request->input('token');
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        $path = self::DIR . '/' . $token . '.json';
        if (! Str::isUuid($token) || ! $disk->exists($path)) {
            return redirect()->route('admin.seo.import')->withErrors(['file' => 'پیش‌نمایش منقضی شده؛ فایل را دوباره بارگذاری کنید.']);
        }
        $count = WordPressImporter::apply((array) json_decode((string) $disk->get($path), true));
        $disk->delete($path);

        return redirect()->route('admin.seo.import')->with('success', $count . ' نوشته/برگه به‌روز شد.');
    }
}
