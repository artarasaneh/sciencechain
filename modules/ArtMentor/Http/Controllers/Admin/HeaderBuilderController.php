<?php

namespace Modules\ArtMentor\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Modules\ArtMentor\Support\HeaderSample;

class HeaderBuilderController extends Controller
{
    /**
     * صفحه __header__ را پیدا یا می‌سازد و builder را باز می‌کند.
     */
    public function edit(): RedirectResponse
    {
        /** @var Page $headerPage */
        $headerPage = Page::firstOrCreate(
            ['slug' => '__header__'],
            [
                'title'   => 'Header Builder',
                'status'  => 'draft',
                'content' => '',
                'config'  => ['containers' => []],
            ]
        );

        return redirect()->route('builder.edit', $headerPage);
    }

    /**
     * یک هدر نمونه کامل با همه 5 widget می‌سازد.
     * فقط یک‌بار اجرا کنید: /admin/header-builder/seed
     *
     * اگر هدر از قبل محتوا داشته باشد بازنویسی نمی‌کند
     * مگر اینکه ?force=1 ارسال شود.
     */
    public function seed(): RedirectResponse
    {
        $existing = Page::where('slug', '__header__')->first();

        // اگر config دارد و force نبوده، مستقیم به builder برو
        if ($existing && !empty($existing->config['containers']) && !request()->boolean('force')) {
            return redirect()
                ->route('builder.edit', $existing)
                ->with('info', 'هدر از قبل ساخته شده. برای بازنویسی ?force=1 اضافه کنید.');
        }

        $config = HeaderSample::config();

        $page = Page::updateOrCreate(
            ['slug' => '__header__'],
            [
                'title'   => 'Header Builder',
                'status'  => 'published',
                'content' => '',
                'config'  => $config,
            ]
        );

        return redirect()
            ->route('builder.edit', $page)
            ->with('success', '✅ هدر نمونه با موفقیت ساخته شد — می‌توانید آن را ویرایش کنید.');
    }
}
