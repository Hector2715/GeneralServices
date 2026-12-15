<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreOrderInventoryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_order_does_not_deduct_stock_until_confirmed_and_restores_on_cancel(): void
    {
        $product = Product::create([
            'name' => 'Capacitor de Arranque 45uF',
            'price_usd' => 12.50,
            'stock' => 10,
            'is_active' => true,
        ]);

        // 1. Pedido creado como pendiente (vía WhatsApp): el stock debe seguir en 10
        $order = Order::create([
        'code' => 'ORD-2026-00001',
        'customer_name' => 'Carlos Pérez',
        'customer_phone' => '04248661573',
        'delivery_type' => 'pickup',
        'total_usd' => 25.00,
        'exchange_rate_snapshot' => 50.0000,
        'status' => 'pending',
        'stock_deducted' => false,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price_usd' => 12.50,
            'subtotal_usd' => 25.00,
        ]);

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertFalse($order->fresh()->stock_deducted);

        // 2. Confirmar pedido: descuenta 2 unidades (10 -> 8) y marca stock_deducted = true
        $this->applyOrderStatusTransition($order->id, 'confirmed');

        $this->assertSame(8, $product->fresh()->stock);
        $this->assertTrue($order->fresh()->stock_deducted);

        // 3. Re-confirmar pedido ya confirmado: NO debe descontar dos veces
        $this->applyOrderStatusTransition($order->id, 'confirmed');

        $this->assertSame(8, $product->fresh()->stock);

        // 4. Cancelar pedido confirmado: devuelve 2 unidades al stock (8 -> 10)
        $this->applyOrderStatusTransition($order->id, 'cancelled');

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertFalse($order->fresh()->stock_deducted);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    private function applyOrderStatusTransition(int $orderId, string $newStatus): void
    {
        DB::transaction(function () use ($orderId, $newStatus) {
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
        });
    }
}