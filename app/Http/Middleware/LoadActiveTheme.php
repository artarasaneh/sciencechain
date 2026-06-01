<?php

namespace App\Http\Middleware;

use App\Services\ThemeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoadActiveTheme
{
    public function __construct(private ThemeService $themeService) {}

    /**
     * مسیرهای view را به پوشه قالب فعال هدایت می‌کند و اطلاعات قالب را با تمام view ها به اشتراک می‌گذارد.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->themeService->applyToViewFinder();

        $theme = $this->themeService->active();

        view()->share('activeTheme', $theme);

        return $next($request);
    }
}
