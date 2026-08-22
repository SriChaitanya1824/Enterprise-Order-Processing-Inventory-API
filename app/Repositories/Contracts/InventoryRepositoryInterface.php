<?php

namespace App\Repositories\Contracts;

use App\Models\Inventory;
use Illuminate\Database\Eloquent\Collection;

interface InventoryRepositoryInterface
{
    public function all(): Collection;

    public function find(int $id): ?Inventory;

    public function findByProduct(int $productId, ?int $variantId = null): ?Inventory;

    public function create(array $data): Inventory;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    public function getLowStock(int $threshold = 10): Collection;
}
