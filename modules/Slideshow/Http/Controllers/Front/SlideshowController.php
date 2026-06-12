<?php

namespace Modules\Slideshow\Http\Controllers\Front;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Slideshow\Models\Slide;

class SlideshowController extends Controller
{
    /**
     * بررسی نصب ماژول و بازگشت اسلایدهای فعال به صورت JSON
     */
    public function index(): JsonResponse
    {
        $isInstalled = DB::table('slideshow_settings')
            ->where('key', 'is_installed')
            ->value('value') === '1';

        if (! $isInstalled) {
            return response()->json(['slides' => [], 'settings' => []]);
        }

        $slides = Slide::active()->ordered()->get()->map(fn (Slide $slide) => [
            'id'               => $slide->id,
            'title'            => $slide->title,
            'subtitle'         => $slide->subtitle,
            'description'      => $slide->description,
            'button_text'      => $slide->button_text,
            'button_url'       => $slide->button_url,
            'background_image' => $slide->getImageUrl(),
        ]);

        $settings = DB::table('slideshow_settings')
            ->pluck('value', 'key');

        return response()->json(compact('slides', 'settings'));
    }
}
