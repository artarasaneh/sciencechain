<?php

namespace Modules\MultiVendor\Listeners;

use Illuminate\Support\Facades\Mail;
use Modules\MultiVendor\Events\VendorRejected;
use Modules\MultiVendor\Mail\VendorRejectedMail;

class NotifyVendorRejected
{
    public function handle(VendorRejected $event): void
    {
        $email = $event->vendor->email ?? $event->vendor->user?->email;

        if ($email) {
            Mail::to($email)->queue(new VendorRejectedMail($event->vendor, $event->reason));
        }
    }
}
