<?php

namespace Modules\Slideshow\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Slideshow\Models\Slide;

class SlideshowAdminController extends Controller
{
    /**
     * لیست همه اسلایدها
     */
    public function index(): View
    {
        $slides = Slide::ordered()->get();

        return view('slideshow::admin.index', compact('slides'));
    }

    /**
     * فرم ایجاد اسلاید جدید
     */
    public function create(): View
    {
        return view('slideshow::admin.create');
    }

    /**
     * ذخیره اسلاید جدید
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'subtitle'         => 'nullable|string|max:255',
            'description'      => 'nullable|string',
            'button_text'      => 'nullable|string|max:100',
            'button_url'       => 'nullable|url|max:500',
            'background_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'sort_order'       => 'nullable|integer|min:0',
            'is_active'        => 'nullable|boolean',
        ]);

        $imageName = null;
        if ($request->hasFile('background_image')) {
            $imageName = $this->uploadImage($request);
        }

        Slide::create([
            'title'            => $validated['title'],
            'subtitle'         => $validated['subtitle'] ?? null,
            'description'      => $validated['description'] ?? null,
            'button_text'      => $validated['button_text'] ?? null,
            'button_url'       => $validated['button_url'] ?? null,
            'background_image' => $imageName,
            'sort_order'       => $validated['sort_order'] ?? 0,
            'is_active'        => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.slideshow.index')
            ->with('success', 'اسلاید جدید با موفقیت ایجاد شد.');
    }

    /**
     * فرم ویرایش اسلاید
     */
    public function edit(Slide $slide): View
    {
        return view('slideshow::admin.edit', compact('slide'));
    }

    /**
     * به‌روزرسانی اسلاید
     */
    public function update(Request $request, Slide $slide): RedirectResponse
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'subtitle'         => 'nullable|string|max:255',
            'description'      => 'nullable|string',
            'button_text'      => 'nullable|string|max:100',
            'button_url'       => 'nullable|url|max:500',
            'background_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'sort_order'       => 'nullable|integer|min:0',
            'is_active'        => 'nullable|boolean',
        ]);

        $data = [
            'title'       => $validated['title'],
            'subtitle'    => $validated['subtitle'] ?? null,
            'description' => $validated['description'] ?? null,
            'button_text' => $validated['button_text'] ?? null,
            'button_url'  => $validated['button_url'] ?? null,
            'sort_order'  => $validated['sort_order'] ?? 0,
            'is_active'   => $request->boolean('is_active', false),
        ];

        if ($request->hasFile('background_image')) {
            // حذف تصویر قدیمی
            if ($slide->background_image) {
                $oldPath = $this->slideshowUploadsPath() . '/' . $slide->background_image;
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
            $data['background_image'] = $this->uploadImage($request);
        }

        $slide->update($data);

        return redirect()->route('admin.slideshow.index')
            ->with('success', 'اسلاید با موفقیت به‌روزرسانی شد.');
    }

    /**
     * حذف اسلاید
     */
    public function destroy(Slide $slide): RedirectResponse
    {
        if ($slide->background_image) {
            $path = $this->slideshowUploadsPath() . '/' . $slide->background_image;
            if (file_exists($path)) {
                unlink($path);
            }
        }

        $slide->delete();

        return redirect()->route('admin.slideshow.index')
            ->with('success', 'اسلاید حذف شد.');
    }

    /** آپلود و ذخیره تصویر در public/uploads/slideshow/ */
    private function uploadImage(Request $request): string
    {
        $file      = $request->file('background_image');
        $imageName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $dest      = $this->slideshowUploadsPath();

        if (! is_dir($dest)) {
            mkdir($dest, 0775, true);
        }

        $file->move($dest, $imageName);

        return $imageName;
    }

    /**
     * مسیر واقعیِ پوشه‌ی uploads/slideshow روی ریشه‌ی وب سرور.
     *
     * هرگز از public_path() مستقیم استفاده نکن: روی هاست اشتراکی این پروژه،
     * ریشه‌ی وب (public_html) از پوشه‌ی کد لاراول (public_html/artacms) جداست،
     * پس public_path() به یک پوشه‌ی غیرقابل‌دسترس از اینترنت اشاره می‌کنه.
     * DOCUMENT_ROOT همیشه (چه لوکال چه روی هر هاستی) ریشه‌ی واقعی وب رو می‌ده.
     */
    private function slideshowUploadsPath(): string
    {
        $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $base    = ($docRoot !== '' && is_dir($docRoot)) ? $docRoot : public_path();

        return $base . '/uploads/slideshow';
    }
}
