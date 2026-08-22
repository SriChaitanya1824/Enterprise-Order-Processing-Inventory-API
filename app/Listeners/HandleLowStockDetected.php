<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use App\Jobs\CheckLowStockJob;
use Illuminate\Support\Facades\Log;

class HandleLowStockDetected
{
    /**
     * Handle the event.
     */
    public function handle(LowStockDetected $event): void
    {
        Log::warning('Low stock detected', [
            'product_id' => $event->inventory->product_id,
            'variant_id' => $event->inventory->product_variant_id,
            'available_quantity' => $event->inventory->available_quantity,
            'threshold' => $event->inventory->low_stock_threshold,
        ]);

        // You can dispatch additional jobs here like:
        // - Send notification to admins/vendors
        // - Auto-reorder if enabled
        // - Update analytics
    }
}
