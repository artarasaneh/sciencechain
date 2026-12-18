<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(private readonly MediaService $mediaService) {}

    /**
     * لیست فایل‌های آپلودشده از storage/app/public/uploads/
     * با امکان فیلتر بر اساس folder
     */
    public function index(Request $request): View
    {
        $disk     = Storage::disk('public');
        $folder   = $request->get('folder', '');
        $search   = trim($request->get('search', ''));
        $type     = $request->get('type', '');
        $date     = $request->get('date', '');
        $viewMode = $request->get('view', 'grid');

        // همه فایل‌ها از پوشه انتخابی یا همه پوشه‌ها
        $rawFiles = $folder
            ? $disk->files("uploads/{$folder}")
            : $disk->allFiles('uploads');

        // ساخت آرایه اطلاعات فایل‌ها
        $files = collect($rawFiles)
            ->map(function (string $path) use ($disk) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $ts  = $disk->lastModified($path);

                return [
                    'path'          => $path,
                    'url'           => $disk->url($path),
                    'name'          => basename($path),
                    'size'          => $disk->size($path),
                    'size_human'    => $this->formatBytes($disk->size($path)),
                    'last_modified' => $ts,
                    'date_human'    => date('Y/m/d', $ts),
                    'extension'     => $ext,
                    'type'          => $this->getFileType($ext),
                    'date_month'    => date('Y-m', $ts),
                    'folder'        => basename(dirname($path)) !== 'uploads' ? basename(dirname($path)) : '',
                ];
            })
            // حذف نسخه‌های thumbnail و medium از نمایش
            ->filter(fn ($f) => ! preg_match('/_(thumb|medium)\.[a-z]+$/i', $f['name']))
            // فیلتر جستجو
            ->when($search, fn ($c) => $c->filter(fn ($f) => mb_stripos($f['name'], $search) !== false))
            // فیلتر نوع
            ->when($type, fn ($c) => $c->filter(fn ($f) => $f['type'] === $type))
            // فیلتر تاریخ
            ->when($date, fn ($c) => $c->filter(fn ($f) => $f['date_month'] === $date))
            ->sortByDesc('last_modified')
            ->values();

        // لیست پوشه‌ها برای فیلتر
        $folders = collect($disk->directories('uploads'))
            ->map(fn ($dir) => basename($dir))
            ->values();

        // ماه‌های موجود برای فیلتر تاریخ
        $dates = $files->pluck('date_month')->unique()->sort()->reverse()->values();

        // صفحه‌بندی دستی
        $perPage     = $viewMode === 'list' ? 20 : 24;
        $currentPage = (int) $request->get('page', 1);
        $paginated   = $files->forPage($currentPage, $perPage);
        $total       = $files->count();

        return view('admin.media.index', compact(
            'paginated', 'total', 'folders', 'folder',
            'perPage', 'currentPage', 'search', 'type',
            'date', 'dates', 'viewMode'
        ));
    }

    /**
     * لیست تصاویر برای پیکر مشترک رسانه (JSON) — نسخه‌ی سبک index() که فقط
     * توسط مودال «انتخاب/آپلود تصویر» (resources/views/admin/partials/_media-picker.blade.php)
     * از هر فرمی در کل ادمین صدا زده می‌شه.
     *
     * صفحه‌بندی واقعی (نه یک سقف ثابت): قبلاً این متد فقط ۱۲۰ فایل آخر رو
     * برمی‌گردوند و بقیه اصلاً در دسترس نبودن مگر با جستجوی دقیق اسم فایل —
     * روی سایتی با تعداد واقعی زیاد آپلود، این یعنی همیشه یک بخش از رسانه
     * (چه قدیمی چه حتی گاهی جدید، بسته به حجم) از پیکر پیش‌فرض غایب بود.
     * الان مثل رسانه‌ی وردپرس، با اسکرول/دکمه‌ی «بارگذاری بیشتر» می‌شه به
     * همه‌ی فایل‌ها رسید.
     *
     * پارامتر `type` (additive، پیش‌فرض 'image' — رفتار قبلی بدون تغییر):
     * ابزارک‌های «صوت»/«فیلم» بوت‌استرپ کاستومایزر با `type: 'audio'`/
     * `type: 'video'` همین پیکر مشترک رو برای فایل‌های صوتی/ویدیویی هم
     * صدا می‌زنن (RULES.md ۴.۱، پیکر مشترک رسانه به‌جای رندرر موازی).
     */
    public function picker(Request $request): JsonResponse
    {
        $disk    = Storage::disk('public');
        $search  = trim((string) $request->get('search', ''));
        $page    = max(1, (int) $request->get('page', 1));
        $perPage = 60;
        $type    = $request->get('type', 'image');
        $extensions = match ($type) {
            'raster-image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'audio' => ['mp3', 'wav', 'ogg', 'm4a', 'flac', 'aac'],
            'video' => ['mp4', 'webm', 'ogg', 'ogv'],
            default => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'],
        };

        $all = collect($disk->allFiles('uploads'))
            ->filter(fn ($p) => in_array(strtolower(pathinfo($p, PATHINFO_EXTENSION)), $extensions, true))
            ->filter(fn ($p) => ! preg_match('/_(thumb|medium)\.[a-z]+$/i', basename($p)))
            ->when($search !== '', fn ($c) => $c->filter(fn ($p) => mb_stripos(basename($p), $search) !== false))
            ->sortByDesc(fn ($p) => $disk->lastModified($p))
            ->values();

        $files = $all
            ->forPage($page, $perPage)
            ->map(fn ($p) => [
                'path' => $p,
                'url'  => $disk->url($p),
                'name' => basename($p),
            ])
            ->values();

        return response()->json([
            'files'    => $files,
            'has_more' => $all->count() > $page * $perPage,
        ]);
    }

    /**
     * تشخیص نوع فایل بر اساس پسوند
     */
    private function getFileType(string $ext): string
    {
        return match (true) {
            in_array($ext, ['jpg','jpeg','png','gif','webp','svg','ico','bmp','tiff']) => 'image',
            in_array($ext, ['mp4','mov','avi','wmv','mkv','webm','flv'])               => 'video',
            in_array($ext, ['mp3','wav','ogg','aac','flac','m4a'])                     => 'audio',
            in_array($ext, ['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','csv']) => 'document',
            default                                                                     => 'other',
        };
    }

    /**
     * آپلود تصویر از طریق MediaService
     * همیشه JSON برمی‌گرداند (برای استفاده در AJAX و ویرایشگر متن)
     *
     * با `type: 'audio'`/`type: 'video'` در بدنه‌ی درخواست (additive —
     * پیش‌فرض 'image' و رفتار/اعتبارسنجی/پاسخ تصویر عیناً دست‌نخورده)
     * آپلود فایل صوتی/ویدیویی می‌کنه، به دستور ابزارک‌های «صوت»/«فیلم»
     * بوت‌استرپ کاستومایزر.
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->input('type') === 'audio') {
            return $this->storeAudio($request);
        }
        if ($request->input('type') === 'video') {
            return $this->storeVideo($request);
        }
        // کشیدن/رها کردن چند تصویر در ویرایشگر Jodit ⇒ همه در **یک** درخواست با
        // کلید `files[0]`, `files[1]`, … (افزودنی؛ مسیر تک‌فایلیِ `file` دست‌نخورده).
        if ($request->hasFile('files')) {
            return $this->storeMany($request);
        }

        $request->validate([
            'file'   => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'folder' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/'],
        ], [
            'file.required' => 'فایلی انتخاب نشده است.',
            'file.image'    => 'فایل باید تصویر باشد.',
            'file.mimes'    => 'فرمت تصویر باید jpg، png، gif یا webp باشد.',
            'file.max'      => 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد.',
            'folder.regex'  => 'نام پوشه فقط می‌تواند شامل حروف کوچک، اعداد، - و _ باشد.',
        ]);

        try {
            $folder = $request->input('folder', 'general');
            $result = $this->mediaService->uploadImage($request->file('file'), $folder);

            return response()->json([
                'success'       => true,
                'url'           => $result['url'],
                'thumbnail_url' => $result['thumbnail_url'],
                'medium_url'    => $result['medium_url'],
                'path'          => $result['original'],
                'message'       => 'تصویر با موفقیت آپلود شد.',
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * آپلود چند تصویر در یک درخواست (`files[]`) — فقط مسیر drag & drop ویرایشگر
     * Jodit. پاسخ `files` (آرایه‌ی آدرس) و `paths` (آرایه‌ی مسیر دیسک) می‌دهد؛
     * `url`/`path` تکی هم برای سازگاری با مصرف‌کننده‌های قدیمی برمی‌گردد.
     */
    private function storeMany(Request $request): JsonResponse
    {
        $request->validate([
            'files'   => ['required', 'array', 'max:20'],
            'files.*' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'folder'  => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/'],
        ], [
            'files.max'       => 'حداکثر ۲۰ تصویر در هر بار.',
            'files.*.image'   => 'فایل باید تصویر باشد.',
            'files.*.mimes'   => 'فرمت تصویر باید jpg، png، gif یا webp باشد.',
            'files.*.max'     => 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد.',
            'folder.regex'    => 'نام پوشه فقط می‌تواند شامل حروف کوچک، اعداد، - و _ باشد.',
        ]);

        try {
            $folder = $request->input('folder', 'general');
            $urls   = [];
            $paths  = [];

            foreach ($request->file('files') as $file) {
                $result  = $this->mediaService->uploadImage($file, $folder);
                $urls[]  = $result['url'];
                $paths[] = $result['original'];
            }

            return response()->json([
                'success' => true,
                'files'   => $urls,
                'paths'   => $paths,
                'url'     => $urls[0] ?? null,
                'path'    => $paths[0] ?? null,
                'message' => count($urls) . ' تصویر با موفقیت آپلود شد.',
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * آپلود فایل صوتی از طریق MediaService::uploadAudio — همون pattern
     * store() ولی قوانین/پیام‌های مخصوص صدا، بدون thumbnail/medium.
     */
    private function storeAudio(Request $request): JsonResponse
    {
        $request->validate([
            'file'   => ['required', 'file', 'mimes:mp3,wav,ogg,m4a,flac,aac', 'max:20480'],
            'folder' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/'],
        ], [
            'file.required' => 'فایلی انتخاب نشده است.',
            'file.mimes'    => 'فرمت فایل صوتی باید mp3، wav، ogg، m4a، flac یا aac باشد.',
            'file.max'      => 'حجم فایل صوتی نباید بیشتر از ۲۰ مگابایت باشد.',
            'folder.regex'  => 'نام پوشه فقط می‌تواند شامل حروف کوچک، اعداد، - و _ باشد.',
        ]);

        try {
            $folder = $request->input('folder', 'general');
            $result = $this->mediaService->uploadAudio($request->file('file'), $folder);

            return response()->json([
                'success' => true,
                'url'     => $result['url'],
                'path'    => $result['original'],
                'message' => 'فایل صوتی با موفقیت آپلود شد.',
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * آپلود فایل ویدیویی از طریق MediaService::uploadVideo — همون pattern
     * storeAudio() ولی قوانین/پیام‌های مخصوص ویدیو، بدون thumbnail/medium.
     */
    private function storeVideo(Request $request): JsonResponse
    {
        $request->validate([
            'file'   => ['required', 'file', 'mimes:mp4,webm,ogg,ogv', 'max:102400'],
            'folder' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/'],
        ], [
            'file.required' => 'فایلی انتخاب نشده است.',
            'file.mimes'    => 'فرمت فایل ویدیویی باید mp4، webm یا ogg باشد.',
            'file.max'      => 'حجم فایل ویدیویی نباید بیشتر از ۱۰۰ مگابایت باشد.',
            'folder.regex'  => 'نام پوشه فقط می‌تواند شامل حروف کوچک، اعداد، - و _ باشد.',
        ]);

        try {
            $folder = $request->input('folder', 'general');
            $result = $this->mediaService->uploadVideo($request->file('file'), $folder);

            return response()->json([
                'success' => true,
                'url'     => $result['url'],
                'path'    => $result['original'],
                'message' => 'فایل ویدیویی با موفقیت آپلود شد.',
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * حذف فایل (تکی یا دسته‌جمعی) و تمام نسخه‌های آن (thumbnail، medium)
     */
    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        // ===================== حذف دسته‌جمعی =====================
        if ($request->boolean('bulk') && $request->has('paths')) {
            $paths = array_filter((array) $request->input('paths', []), function (string $p) {
                return ! str_contains($p, '..') && str_starts_with($p, 'uploads/');
            });

            $count = 0;
            foreach ($paths as $path) {
                if ($this->mediaService->deleteImage($path)) {
                    $count++;
                }
            }

            return redirect()
                ->route('admin.media.index')
                ->with('success', "{$count} فایل با موفقیت حذف شد.");
        }

        // ===================== حذف تکی =====================
        $request->validate([
            'path' => ['required', 'string'],
        ], [
            'path.required' => 'مسیر فایل مشخص نشده است.',
        ]);

        $path = $request->input('path');

        // جلوگیری از path traversal
        if (str_contains($path, '..') || ! str_starts_with($path, 'uploads/')) {
            $message = 'مسیر فایل معتبر نیست.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message], 403)
                : back()->withErrors(['delete' => $message]);
        }

        $deleted = $this->mediaService->deleteImage($path);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $deleted,
                'message' => $deleted ? 'فایل با موفقیت حذف شد.' : 'فایل یافت نشد.',
            ]);
        }

        return redirect()
            ->route('admin.media.index')
            ->with($deleted ? 'success' : 'error', $deleted ? 'فایل با موفقیت حذف شد.' : 'فایل یافت نشد.');
    }

    /**
     * تبدیل byte به فرمت خوانا
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1_048_576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1_048_576, 1) . ' MB';
    }
}
