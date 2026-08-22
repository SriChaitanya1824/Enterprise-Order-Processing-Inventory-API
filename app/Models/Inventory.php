<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'inventory';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'product_variant_id',
        'quantity',
        'reserved_quantity',
        'low_stock_threshold',
        'last_restocked_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_restocked_at' => 'datetime',
    ];

    /**
     * Get the product that owns the inventory.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the product variant that owns the inventory.
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Get available quantity.
     * Available quantity should never be negative.
     */
    public function getAvailableQuantityAttribute(): int
    {
        return max(0, $this->quantity - $this->reserved_quantity);
    }

    /**
     * Check if inventory is low.
     */
    public function isLowStock(): bool
    {
        return $this->available_quantity <= $this->low_stock_threshold;
    }

    /**
     * Check if has sufficient quantity.
     */
    public function hasSufficientQuantity(int $requested): bool
    {
        return $this->available_quantity >= $requested;
    }

    /**
     * Reserve quantity.
     */
    public function reserve(int $quantity): bool
    {
        if (!$this->hasSufficientQuantity($quantity)) {
            return false;
        }

        $this->reserved_quantity += $quantity;
        return $this->save();
    }

    /**
     * Release reserved quantity.
     */
    public function release(int $quantity): bool
    {
        $this->reserved_quantity -= $quantity;
        return $this->save();
    }

    /**
     * Deduct quantity.
     */
    public function deduct(int $quantity): bool
    {
        $this->quantity -= $quantity;
        $this->reserved_quantity -= $quantity;
        return $this->save();
    }

    /**
     * Restore quantity.
     */
    public function restore(int $quantity): bool
    {
        $this->quantity += $quantity;
        return $this->save();
    }
}
