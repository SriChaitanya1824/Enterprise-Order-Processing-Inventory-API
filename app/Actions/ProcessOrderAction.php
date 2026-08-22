<?php

namespace App\Actions;

use App\Models\Order;
use App\Services\InventoryService;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProcessOrderAction
{
    public function __construct(
        private OrderService $orderService,
        private InventoryService $inventoryService
    ) {
    }

    /**
     * Execute the action.
     */
    public function execute(array $data): Order
    {
        $this->validate($data);

        return DB::transaction(function () use ($data) {
            // Calculate totals
            $subtotal = 0;
            foreach ($data['items'] as &$item) {
                $item['subtotal'] = $item['quantity'] * $item['unit_price'];
                $subtotal += $item['subtotal'];
            }

            $data['subtotal'] = $subtotal;
            $data['tax'] = $data['tax'] ?? 0;
            $data['shipping'] = $data['shipping'] ?? 0;
            $data['total'] = $subtotal + $data['tax'] + $data['shipping'];

            // Create order
            return $this->orderService->createOrder($data);
        });
    }

    /**
     * Validate order data.
     */
    private function validate(array $data): void
    {
        $validator = Validator::make($data, [
            'customer_id' => 'required|exists:users,id',
            'shipping_address' => 'required|string',
            'billing_address' => 'nullable|string',
            'notes' => 'nullable|string',
            'tax' => 'nullable|numeric|min:0',
            'shipping' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Check inventory availability
        foreach ($data['items'] as $item) {
            if (!$this->inventoryService->hasSufficientQuantity(
                $item['product_id'],
                $item['quantity'],
                $item['product_variant_id'] ?? null
            )) {
                throw new \Exception('Insufficient inventory for product ID: ' . $item['product_id']);
            }
        }
    }
}
