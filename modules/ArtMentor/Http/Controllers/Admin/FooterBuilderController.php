<?php

namespace Modules\ArtMentor\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;

class FooterBuilderController extends Controller
{
    /**
     * صفحه __footer__ را پیدا یا می‌سازد و builder را باز می‌کند
     *
     * این صفحه خاص توسط PageController معمولی نمایش داده نمی‌شود —
     * فقط _footer.blade.php از config آن استفاده می‌کند.
     */
    public function edit()
    {
        /** @var Page $footerPage */
        $footerPage = Page::firstOrCreate(
            ['slug' => '__footer__'],
            [
                'title'   => 'Footer Builder',
                'status'  => 'draft',
                'content' => '',
                'config'  => ['containers' => []],
            ]
        );

        return redirect()->route('builder.edit', $footerPage);
    }
}
