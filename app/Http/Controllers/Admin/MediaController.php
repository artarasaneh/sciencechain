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
        $disk   = Storage::disk('public');
        $folder = $request->get('folder', '');

        // ساخت path پایه برای نمایش
        $basePath = $folder ? "uploads/{$folder}" : 'uploads';

        $allFiles = $disk->files($basePath);

        // ساخت آرایه اطلاعات فایل‌ها
        $files = collect($allFiles)
            ->map(function (string $path) use ($disk) {
                return [
                    'path'         => $path,
                    'url'          => $disk->url($path),
                    'name'         => basename($path),
                    'size'         => $disk->size($path),
                    'size_human'   => $this->formatBytes($disk->size($path)),
                    'last_modified' => $disk->lastModified($path),
                    'extension'    => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
                ];
            })
            ->sortByDesc('last_modified')
            ->values();

        // لیست folder ها برای فیلتر
        $folders = collect($disk->directories('uploads'))
            ->map(fn ($dir) => basename($dir))
            ->values();

        // صفحه‌بندی دستی
        $perPage      = 24;
        $currentPage  = (int) $request->get('page', 1);
        $paginated    = $files->forPage($currentPage, $perPage);
        $total        = $files->count();

        return view('admin.media.index', compact('paginated', 'total', 'folders', 'folder', 'perPage', 'currentPage'));
    }

    /**
     * آپلود تصویر از طریق MediaService
     * همیشه JSON برمی‌گرداند (برای استفاده در AJAX و ویرایشگر متن)
     */
    public function store(Request $request): JsonResponse
    {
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
     * حذف فایل و تمام نسخه‌هایش (thumbnail، medium)
     * path به صورت query string ارسال می‌شود
     */
    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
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
