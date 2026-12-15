<?php

namespace App\Services\Store;

use App\Models\Product;
use Illuminate\Support\Facades\Session;

class CartService
{
    private const SESSION_KEY = 'gsm_cart';

    public function getItems(): array
    {
        return Session::get(self::SESSION_KEY, []);
    }

    public function count(): int
    {
        return array_sum(array_column($this->getItems(), 'quantity'));
    }

    public function totalUsd(): float
    {
        $total = 0;
        foreach ($this->getItems() as $item) {
            $total += $item['price_usd'] * $item['quantity'];
        }

        return round($total, 2);
    }

    public function add(int $productId, int $quantity = 1): void
    {
        $product = Product::where('is_active', true)->findOrFail($productId);
        $cart = $this->getItems();

        $currentQty = $cart[$productId]['quantity'] ?? 0;
        $newQty = min($product->stock, $currentQty + $quantity);

        if ($newQty <= 0) {
            return;
        }

        $cart[$productId] = [
            'product_id' => $product->id,
            'name' => $product->name,
            'brand' => $product->brand,
            'price_usd' => (float) $product->price_usd,
            'stock' => $product->stock,
            'quantity' => $newQty,
        ];

        Session::put(self::SESSION_KEY, $cart);
    }

    public function updateQuantity(int $productId, int $quantity): void
    {
        $cart = $this->getItems();
        if (! isset($cart[$productId])) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId]['quantity'] = min($cart[$productId]['stock'], $quantity);
        }

        Session::put(self::SESSION_KEY, $cart);
    }

    public function remove(int $productId): void
    {
        $cart = $this->getItems();
        unset($cart[$productId]);
        Session::put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }
}