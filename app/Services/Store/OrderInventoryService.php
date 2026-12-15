<?php

namespace App\Services\Store;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderInventoryService
{
    public function changeStatus(int $orderId, string $newStatus): Order
    {
        return DB::transaction(function () use ($orderId, $newStatus) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($orderId);

            if (in_array($newStatus, ['confirmed', 'delivered'], true) && ! $order->stock_deducted) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)
                            ->where('stock', '>=', $item->quantity)
                            ->decrement('stock', $item->quantity);
                    }
                }
                $order->stock_deducted = true;
            }

            if ($newStatus === 'cancelled' && $order->stock_deducted) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)
                            ->increment('stock', $item->quantity);
                    }
                }
                $order->stock_deducted = false;
            }

            $order->status = $newStatus;
            $order->save();

            return $order->fresh(['items']);
        });
    }
}