<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Jobs\SendOrderEmailJob;

class HandleOrderStatusChanged
{
    /**
     * Handle the event.
     */
    public function handle(OrderStatusChanged $event): void
    {
        // Send status update email
        SendOrderEmailJob::dispatch($event->order, 'status_changed');
    }
}
