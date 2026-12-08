<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ShopController extends Controller
{
    /**
     * نام مسیر `shop.index` وقتی ماژول Shop غیرفعال است (ماژول فعال همین مسیر را با
     * کنترلر خودش بازتعریف می‌کند). ۲۰۲۶-۱۲-۰۸: نسخه‌ی قبلی روی جدول legacy_products
     * ستون‌های status/title را می‌خواست که وجود ندارند (خطای ۵۰۰) و ویوی کپی‌شده از
     * قالب RedParts را رندر می‌کرد که از هسته حذف شد ⇒ بدون ماژول فروشگاه، فروشگاهی نیست.
     */
    public function index(): View
    {
        abort(404);
    }
}
