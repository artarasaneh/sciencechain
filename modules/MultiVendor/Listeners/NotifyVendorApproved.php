<?php

namespace Modules\MultiVendor\Listeners;

use Illuminate\Support\Facades\Mail;
use Modules\MultiVendor\Events\VendorApproved;
use Modules\MultiVendor\Mail\VendorApprovedMail;

class NotifyVendorApproved
{
    public function handle(VendorApproved $event): void
    {
        $email = $event->vendor->email ?? $event->vendor->user?->email;

        if ($email) {
            Mail::to($email)->queue(new VendorApprovedMail($event->vendor));
        }
    }
}
