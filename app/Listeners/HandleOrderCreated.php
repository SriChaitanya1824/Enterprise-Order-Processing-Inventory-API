<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Jobs\GenerateInvoicePdfJob;
use App\Jobs\SendOrderEmailJob;

class HandleOrderCreated
{
    /**
     * Handle the event.
     */
    public function handle(OrderCreated $event): void
    {
        // Send order confirmation email
        SendOrderEmailJob::dispatch($event->order, 'created');

        // Generate invoice PDF
        GenerateInvoicePdfJob::dispatch($event->order);
    }
}
