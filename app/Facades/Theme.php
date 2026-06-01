<?php

namespace App\Facades;

use App\Models\Theme as ThemeModel;
use App\Services\ThemeService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ThemeModel|null active()
 * @method static string asset(string $path)
 * @method static string view(string $name)
 * @method static ThemeModel activate(string $slug)
 * @method static void clearCache()
 *
 * @see ThemeService
 */
class Theme extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ThemeService::class;
    }
}
