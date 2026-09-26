<?php

namespace App\Observers;

use App\Models\Menu;
use App\Models\Page;
use App\Services\MenuService;

/**
 * پیاده‌سازی واقعیِ «افزودن خودکار برگه‌های رده‌بالا به این فهرست»
 * (فیلد `Menu.auto_add_new_pages`). چون جدول واقعی `pages` اصلاً ستون
 * سلسله‌مراتبی (parent_id) نداره، هر برگه‌ای همیشه «رده‌بالا»ست — پس
 * این ویژگی یعنی: هر برگه‌ی منتشرشده‌ی *جدید*، خودکار به انتهای هر
 * فهرستی که این تاگل رو فعال کرده اضافه می‌شه.
 */
class PageObserver
{
    public function created(Page $page): void
    {
        $this->maybeAppend($page);
    }

    public function updated(Page $page): void
    {
        // فقط دقیقاً لحظه‌ی گذار به «منتشرشده» — نه هر ذخیره‌ی دیگه‌ای
        // روی یک برگه‌ی از قبل منتشرشده (که باعث افزودن تکراری می‌شد).
        if ($page->wasChanged('status') && $page->status === 'published') {
            $this->maybeAppend($page);
        }
    }

    private function maybeAppend(Page $page): void
    {
        if ($page->status !== 'published') {
            return;
        }

        $url = route('page.show', $page->slug);

        Menu::where('auto_add_new_pages', true)->each(function (Menu $menu) use ($page, $url): void {
            $items = $menu->items ?? [];

            $alreadyThere = collect($items)->contains(fn (array $item) => ($item['url'] ?? null) === $url);
            if ($alreadyThere) {
                return;
            }

            $items[] = [
                'label' => $page->title,
                'url' => $url,
                'target' => '_self',
                'is_active' => true,
                'children' => [],
            ];

            $menu->update(['items' => $items]);
            app(MenuService::class)->clearCache($menu->location);
        });
    }
}
