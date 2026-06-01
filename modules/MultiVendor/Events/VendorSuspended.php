<?php

namespace Modules\MultiVendor\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\MultiVendor\Models\Vendor;

class VendorSuspended
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Vendor $vendor) {}
}
