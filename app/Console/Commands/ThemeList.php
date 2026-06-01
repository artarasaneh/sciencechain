<?php

namespace App\Console\Commands;

use App\Models\Theme;
use Illuminate\Console\Command;

class ThemeList extends Command
{
    protected $signature = 'theme:list';
    protected $description = 'لیست تمام قالب‌های ثبت‌شده را نمایش می‌دهد';

    public function handle(): int
    {
        $themes = Theme::all(['id', 'name', 'slug', 'version', 'author', 'is_active']);

        if ($themes->isEmpty()) {
            $this->warn('هیچ قالبی ثبت نشده است.');
            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'نام', 'Slug', 'ورژن', 'سازنده', 'وضعیت'],
            $themes->map(fn ($t) => [
                $t->id,
                $t->name,
                $t->slug,
                $t->version,
                $t->author ?? '—',
                $t->is_active ? '<fg=green>فعال</>' : '<fg=red>غیرفعال</>',
            ])->toArray(),
        );

        return self::SUCCESS;
    }
}
