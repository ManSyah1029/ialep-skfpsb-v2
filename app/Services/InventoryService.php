<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\FeedingLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public function addStock(Product $product, float $qty, User $user, ?string $notes = null): InventoryMovement
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Stock addition quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $qty, $user, $notes): InventoryMovement {
            $locked = Product::query()->where('id', $product->id)->lockForUpdate()->firstOrFail();

            $newBalance = round((float) $locked->stock_quantity + $qty, 2);
            $locked->update(['stock_quantity' => $newBalance]);

            $movement = InventoryMovement::query()->create([
                'product_id' => $locked->id,
                'operating_unit_id' => $locked->operating_unit_id,
                'movement_type' => InventoryMovement::TYPE_STOCK_IN,
                'quantity_change' => $qty,
                'balance_after' => $newBalance,
                'notes' => $notes ?: 'Warehouse stock addition',
                'recorded_by' => $user->id,
            ]);

            AuditLog::record('inventory.stock_in', $locked, null, [
                'quantity_added' => $qty,
                'balance_after' => $newBalance,
            ], $user->id);

            return $movement;
        });
    }

    /**
     * Atomically record daily herd feed consumption and deduct from warehouse inventory.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordFarmFeeding(array $data, User $user): FeedingLog
    {
        $qty = round((float) $data['quantity_consumed'], 2);
        if ($qty <= 0) {
            throw new InvalidArgumentException('Quantity consumed must be greater than zero.');
        }

        return DB::transaction(function () use ($data, $qty, $user): FeedingLog {
            $locked = Product::query()->where('id', $data['product_id'])->lockForUpdate()->firstOrFail();

            if (! $locked->is_feed_item) {
                throw new InvalidArgumentException('Selected product is not marked as a farm feed item.');
            }

            if ($locked->available_stock < $qty) {
                throw new InvalidArgumentException(
                    "Insufficient available stock for {$locked->name}. Available: {$locked->available_stock} {$locked->unit_of_measure}."
                );
            }

            $newBalance = round((float) $locked->stock_quantity - $qty, 2);
            $locked->update(['stock_quantity' => $newBalance]);

            $feedingLog = FeedingLog::query()->create([
                'operating_unit_id' => $data['operating_unit_id'],
                'product_id' => $locked->id,
                'feeding_date' => $data['feeding_date'],
                'quantity_consumed' => $qty,
                'cattle_headcount' => (int) $data['cattle_headcount'],
                'pasture_or_pen' => $data['pasture_or_pen'] ?: null,
                'remarks' => $data['remarks'] ?: null,
                'recorded_by' => $user->id,
            ]);

            InventoryMovement::query()->create([
                'product_id' => $locked->id,
                'operating_unit_id' => $data['operating_unit_id'],
                'movement_type' => InventoryMovement::TYPE_FARM_FEED,
                'quantity_change' => -$qty,
                'balance_after' => $newBalance,
                'reference_type' => FeedingLog::class,
                'reference_id' => $feedingLog->id,
                'notes' => "Herd feeding ({$data['cattle_headcount']} head)",
                'recorded_by' => $user->id,
            ]);

            AuditLog::record('inventory.farm_feeding', $feedingLog, null, [
                'product_id' => $locked->id,
                'quantity_consumed' => $qty,
                'balance_after' => $newBalance,
            ], $user->id);

            return $feedingLog;
        });
    }

    public function adjustStock(Product $product, float $delta, User $user, string $notes): InventoryMovement
    {
        if (round($delta, 2) === 0.0) {
            throw new InvalidArgumentException('Adjustment quantity cannot be zero.');
        }

        return DB::transaction(function () use ($product, $delta, $user, $notes): InventoryMovement {
            $locked = Product::query()->where('id', $product->id)->lockForUpdate()->firstOrFail();

            $newBalance = round((float) $locked->stock_quantity + $delta, 2);
            if ($newBalance < (float) $locked->reserved_quantity) {
                throw new InvalidArgumentException('Cannot adjust stock below currently reserved quantity.');
            }

            $locked->update(['stock_quantity' => $newBalance]);

            $movement = InventoryMovement::query()->create([
                'product_id' => $locked->id,
                'operating_unit_id' => $locked->operating_unit_id,
                'movement_type' => InventoryMovement::TYPE_MANUAL_ADJUSTMENT,
                'quantity_change' => $delta,
                'balance_after' => $newBalance,
                'notes' => $notes,
                'recorded_by' => $user->id,
            ]);

            AuditLog::record('inventory.adjusted', $locked, null, [
                'delta' => $delta,
                'balance_after' => $newBalance,
                'notes' => $notes,
            ], $user->id);

            return $movement;
        });
    }

    public function lowStockProducts(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->whereRaw('(stock_quantity - reserved_quantity) <= low_stock_threshold')
            ->orderByRaw('(stock_quantity - reserved_quantity) asc')
            ->get();
    }

    public function lowStockCount(): int
    {
        return Product::query()
            ->where('is_active', true)
            ->whereRaw('(stock_quantity - reserved_quantity) <= low_stock_threshold')
            ->count();
    }

    public function reserveStock(Product $product, int $qty, Order $order): InventoryMovement
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Reservation quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $qty, $order): InventoryMovement {
            $locked = Product::query()->where('id', $product->id)->lockForUpdate()->firstOrFail();

            if ($locked->available_stock < $qty) {
                throw new InvalidArgumentException(
                    "Insufficient available stock for {$locked->name}. Available: {$locked->available_stock}."
                );
            }

            $newReserved = round((float) $locked->reserved_quantity + $qty, 2);
            $locked->update(['reserved_quantity' => $newReserved]);

            return InventoryMovement::query()->create([
                'product_id' => $locked->id,
                'operating_unit_id' => $locked->operating_unit_id,
                'movement_type' => InventoryMovement::TYPE_ORDER_RESERVATION,
                'quantity_change' => -$qty,
                'balance_after' => $locked->available_stock,
                'reference_type' => Order::class,
                'reference_id' => $order->id,
                'notes' => "Reserved for order {$order->order_no}",
                'recorded_by' => $order->user_id,
            ]);
        });
    }

    public function releaseReservedStock(Product $product, int $qty, Order $order, string $reason): InventoryMovement
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Release quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $qty, $order, $reason): InventoryMovement {
            $locked = Product::query()->where('id', $product->id)->lockForUpdate()->firstOrFail();

            $newReserved = max(0.0, round((float) $locked->reserved_quantity - $qty, 2));
            $locked->update(['reserved_quantity' => $newReserved]);

            return InventoryMovement::query()->create([
                'product_id' => $locked->id,
                'operating_unit_id' => $locked->operating_unit_id,
                'movement_type' => InventoryMovement::TYPE_RESERVATION_RELEASE,
                'quantity_change' => $qty,
                'balance_after' => $locked->available_stock,
                'reference_type' => Order::class,
                'reference_id' => $order->id,
                'notes' => "{$reason} ({$order->order_no})",
                'recorded_by' => null,
            ]);
        });
    }

    public function commitReservedStock(Product $product, int $qty, Order $order): InventoryMovement
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Commit quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $qty, $order): InventoryMovement {
            $locked = Product::query()->where('id', $product->id)->lockForUpdate()->firstOrFail();

            $newReserved = max(0.0, round((float) $locked->reserved_quantity - $qty, 2));
            $newStock = max(0.0, round((float) $locked->stock_quantity - $qty, 2));

            $locked->update([
                'reserved_quantity' => $newReserved,
                'stock_quantity' => $newStock,
            ]);

            return InventoryMovement::query()->create([
                'product_id' => $locked->id,
                'operating_unit_id' => $locked->operating_unit_id,
                'movement_type' => InventoryMovement::TYPE_ORDER_DEDUCTION,
                'quantity_change' => -$qty,
                'balance_after' => $newStock,
                'reference_type' => Order::class,
                'reference_id' => $order->id,
                'notes' => "Committed paid order {$order->order_no}",
                'recorded_by' => $order->user_id,
            ]);
        });
    }

    public function deductStockDirectly(Product $product, int $qty, Order $order): InventoryMovement
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Deduction quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $qty, $order): InventoryMovement {
            $locked = Product::query()->where('id', $product->id)->lockForUpdate()->firstOrFail();

            if ($locked->available_stock < $qty) {
                throw new InvalidArgumentException(
                    "Insufficient available stock for {$locked->name}. Available: {$locked->available_stock}."
                );
            }

            $newStock = round((float) $locked->stock_quantity - $qty, 2);
            $locked->update(['stock_quantity' => $newStock]);

            return InventoryMovement::query()->create([
                'product_id' => $locked->id,
                'operating_unit_id' => $locked->operating_unit_id,
                'movement_type' => InventoryMovement::TYPE_ORDER_DEDUCTION,
                'quantity_change' => -$qty,
                'balance_after' => $newStock,
                'reference_type' => Order::class,
                'reference_id' => $order->id,
                'notes' => "COD order deduction ({$order->order_no})",
                'recorded_by' => $order->user_id,
            ]);
        });
    }
}
