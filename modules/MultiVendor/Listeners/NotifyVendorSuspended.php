<?php

namespace Modules\MultiVendor\Listeners;

use Modules\MultiVendor\Events\VendorSuspended;

class NotifyVendorSuspended
{
    public function handle(VendorSuspended $event): void
    {
        // در صورت نیاز ایمیل اطلاع‌رسانی ارسال شود
    }
}
