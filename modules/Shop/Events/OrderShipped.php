<?php

namespace Modules\Shop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Models\Order;

class OrderShipped
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Order $order) {}
}
