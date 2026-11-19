<?php

namespace App\Events;

use App\Models\Page;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * یک برگه از روی برگه‌ی دیگر کپی شد (۲۰۲۶-۱۱-۱۹). ماژول‌ها داده‌ی وابسته‌ی خودشان را با این رخداد کپی می‌کنند
 * (مثلاً ماژول سئو: seo_meta) تا هسته به هیچ ماژولی وابسته نشود.
 */
class PageDuplicated
{
    use Dispatchable;

    /**
     * @param  Page  $source  برگه‌ی اصلی
     * @param  Page  $copy  کپی تازه (ذخیره‌شده)
     */
    public function __construct(public Page $source, public Page $copy)
    {
    }
}
