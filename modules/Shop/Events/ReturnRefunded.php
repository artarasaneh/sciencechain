<?php

namespace Modules\Shop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Models\ReturnRequest;

/**
 * پول یک درخواست مرجوعی برگشت (کیف پول یا هر روش دیگر) — ۲۰۲۶-۱۲-۰۸.
 *
 * قلمِ آن درخواست (`order_item_id`) پس گرفته شده است؛ ماژولی که با آن قلم چیزی داده (مثل دسترسی دوره در ماژول
 * آموزش) همین‌جا پسش می‌گیرد. `ReturnService::processRefund()` بعد از ثبت استرداد شلیکش می‌کند.
 */
class ReturnRefunded
{
    use Dispatchable, SerializesModels;

    /**
     * @param  ReturnRequest  $returnRequest  درخواستی که حالا «استرداد شده» است
     */
    public function __construct(public readonly ReturnRequest $returnRequest) {}
}
