<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\SystemSetting;
use App\Services\Currency\BcvRateService;
use App\Services\Store\CartService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public bool $isOpen = false;
    public string $customerName = '';
    public string $customerPhone = '';
    public string $deliveryType = 'pickup';
    public string $deliveryAddress = '';
    public ?Order $createdOrder = null;

    public function mount(): void
    {
        if (auth()->check()) {
            $this->customerName = auth()->user()->name ?? '';
            $this->customerPhone = auth()->user()->phone ?? '';
        }
    }

    #[On('toggle-cart')]
    public function toggle(): void
    {
        $this->isOpen = ! $this->isOpen;
    }

    #[On('cart-updated')]
    public function refreshCart(): void
    {
        // Fuerza re-render del drawer al agregar desde el catálogo
    }

    public function increment(int $productId, CartService $cart): void
    {
        $items = $cart->getItems();
        if (isset($items[$productId])) {
            $cart->updateQuantity($productId, $items[$productId]['quantity'] + 1);
            $this->dispatch('cart-updated');
        }
    }

    public function decrement(int $productId, CartService $cart): void
    {
        $items = $cart->getItems();
        if (isset($items[$productId])) {
            $cart->updateQuantity($productId, $items[$productId]['quantity'] - 1);
            $this->dispatch('cart-updated');
        }
    }

    public function removeItem(int $productId, CartService $cart): void
    {
        $cart->remove($productId);
        $this->dispatch('cart-updated');
    }

    public function checkout(CartService $cart, BcvRateService $rateService): void
    {
        $items = $cart->getItems();
        if (empty($items)) {
            return;
        }

        $this->validate([
            'customerName' => 'required|string|min:3|max:100',
            'customerPhone' => ['required', 'regex:/^[0-9]{10,11}$/'],
            'deliveryType' => 'required|in:pickup,delivery',
            'deliveryAddress' => 'required_if:deliveryType,delivery|nullable|string|max:250',
        ], [
            'customerName.required' => 'Ingresa tu nombre.',
            'customerPhone.required' => 'Ingresa tu teléfono o WhatsApp.',
            'customerPhone.regex' => 'El teléfono debe contener solo números (10 u 11 dígitos, ej. 04248661573).',
            'deliveryAddress.required_if' => 'Indica la dirección para el delivery en Pariaguán.',
        ]);

        $rate = $rateService->getCurrentRate();
        $totalUsd = $cart->totalUsd();

        $this->createdOrder = DB::transaction(function () use ($items, $totalUsd, $rate) {
            $order = Order::create([
                'code' => 'ORD-' . now()->format('Y') . '-' . strtoupper(Str::random(5)),
                'user_id' => auth()->id(),
                'customer_name' => $this->customerName,
                'customer_phone' => $this->customerPhone,
                'delivery_type' => $this->deliveryType,
                'delivery_address' => $this->deliveryAddress,
                'total_usd' => $totalUsd,
                'exchange_rate_snapshot' => $rate,
                'status' => 'pending',
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'product_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'unit_price_usd' => $item['price_usd'],
                    'subtotal_usd' => round($item['price_usd'] * $item['quantity'], 2),
                ]);
            }

            return $order;
        });

        $cart->clear();
        $this->dispatch('cart-updated');
    }

    public function resetOrderState(): void
    {
        $this->createdOrder = null;
        $this->isOpen = false;
    }

    #[Computed]
    public function items(): array
    {
        return app(CartService::class)->getItems();
    }

    #[Computed]
    public function totalUsd(): float
    {
        return app(CartService::class)->totalUsd();
    }

    #[Computed]
    public function bcvRate(): float
    {
        return app(BcvRateService::class)->getCurrentRate();
    }

    #[Computed]
    public function whatsappOrderUrl(): string
    {
        if (! $this->createdOrder) {
            return '#';
        }

        $rawPhone = SystemSetting::getValue('whatsapp_number', '584248661573');
        $phone = preg_replace('/\D/', '', (string) $rawPhone);
        if (str_starts_with($phone, '0')) {
            $phone = '58' . substr($phone, 1);
        }

        $lines = $this->createdOrder->items->map(
            fn ($i) => "• {$i->quantity}x {$i->product_name} (\${$i->subtotal_usd})"
        )->implode("\n");

        $delivery = $this->createdOrder->delivery_type === 'pickup'
            ? 'Retiro en tienda (Pariaguán)'
            : "Delivery: {$this->createdOrder->delivery_address}";

        $msg = "Hola *General Service Morales*, quiero confirmar disponibilidad y pago del pedido *{$this->createdOrder->code}*:"
             . "• *Modalidad:* {$delivery}\n"
             . "• *Total:* \${$this->createdOrder->total_usd} USD (Bs. " . number_format($this->createdOrder->total_usd * $this->createdOrder->exchange_rate_snapshot, 2, ',', '.') . ")";

        return "https://wa.me/{$phone}?text=" . urlencode($msg);
    }
};
?>

<div>
    @if ($isOpen)
        <div class="fixed inset-0 z-50 flex justify-end bg-slate-950/60 backdrop-blur-xs">
            <div class="bg-white w-full max-w-md h-full shadow-2xl flex flex-col justify-between overflow-hidden">

                {{-- Cabecera del Carrito --}}
                <div class="p-5 bg-brand-dark text-white flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-lg">Tu Carrito de Repuestos</h3>
                        <p class="text-xs text-slate-300">Tasa BCV: Bs. {{ number_format($this->bcvRate, 2, ',', '.') }} / USD</p>
                    </div>
                    <button type="button" wire:click="toggle"
                            class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-slate-700 flex items-center justify-center text-slate-300 cursor-pointer">
                        ✕
                    </button>
                </div>

                {{-- Cuerpo del Carrito --}}
                <div class="flex-1 overflow-y-auto p-5 space-y-4">
                    @if ($createdOrder)
                        <div class="p-5 rounded-2xl bg-emerald-50 border border-emerald-200 text-center space-y-4">
                            <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold">
                                Pedido {{ $createdOrder->code }} Registrado
                            </span>
                            <h4 class="text-lg font-extrabold text-slate-900">¡Gracias por tu compra!</h4>
                            <p class="text-xs text-slate-600">
                                Envía el comprobante por WhatsApp para coordinar el pago y entrega en Pariaguán.
                            </p>
                            <a href="{{ $this->whatsappOrderUrl }}" target="_blank"
                               class="block w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition">
                                Confirmar Pedido por WhatsApp
                            </a>
                            <button type="button" wire:click="resetOrderState"
                                    class="block w-full py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                                Cerrar ventana
                            </button>
                        </div>
                    @elseif (empty($this->items))
                        <div class="py-16 text-center space-y-2">
                            <p class="font-bold text-slate-700">Tu carrito está vacío</p>
                            <p class="text-xs text-slate-500">Explora el catálogo de repuestos, capacitores, gases refrigerantes y materiales eléctricos.</p>
                        </div>
                    @else
                        {{-- Lista de productos --}}
                        <div class="space-y-3">
                            @foreach ($this->items as $item)
                                <div class="p-3.5 rounded-xl border border-slate-200 flex items-center justify-between gap-3">
                                    <div class="space-y-0.5">
                                        <div class="font-bold text-sm text-slate-900">{{ $item['name'] }}</div>
                                        <div class="text-xs text-slate-500">
                                            ${{ number_format($item['price_usd'], 2) }} c/u • Bs. {{ number_format($item['price_usd'] * $this->bcvRate, 2, ',', '.') }}
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <button type="button" wire:click="decrement({{ $item['product_id'] }})"
                                                class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-sm cursor-pointer">-</button>
                                        <span class="w-7 text-center text-xs font-extrabold">{{ $item['quantity'] }}</span>
                                        <button type="button" wire:click="increment({{ $item['product_id'] }})"
                                                class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-sm cursor-pointer">+</button>
                                        <button type="button" wire:click="removeItem({{ $item['product_id'] }})"
                                                class="ml-1 text-xs text-rose-500 hover:text-rose-700 font-bold cursor-pointer">✕</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Datos de Checkout Rápido --}}
                        <div class="pt-4 border-t border-slate-200 space-y-3">
                            <h4 class="text-xs font-extrabold uppercase text-slate-500">Datos para la Entrega</h4>

                            <input type="text" wire:model="customerName" placeholder="Tu Nombre y Apellido *"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                            @error('customerName') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                            <input type="tel" input-mode="numeric" max-length="11" x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 11)" wire:model="customerPhone" placeholder="Teléfono / WhatsApp *"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                            @error('customerPhone') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" wire:click="$set('deliveryType', 'pickup')"
                                        class="py-2 px-3 rounded-xl border text-xs font-bold cursor-pointer
                                        {{ $deliveryType === 'pickup' ? 'border-brand-primary bg-sky-50 text-brand-primary' : 'border-slate-200 text-slate-600' }}">
                                    Retiro en Tienda
                                </button>
                                <button type="button" wire:click="$set('deliveryType', 'delivery')"
                                        class="py-2 px-3 rounded-xl border text-xs font-bold cursor-pointer
                                        {{ $deliveryType === 'delivery' ? 'border-brand-primary bg-sky-50 text-brand-primary' : 'border-slate-200 text-slate-600' }}">
                                    Delivery Pariaguán
                                </button>
                            </div>

                            @if ($deliveryType === 'delivery')
                                <input type="text" wire:model="deliveryAddress" placeholder="Dirección exacta de entrega *"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                                @error('deliveryAddress') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Pie del Carrito con Totales Duales --}}
                @if (! empty($this->items) && ! $createdOrder)
                    <div class="p-5 bg-slate-50 border-t border-slate-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-500">Total Estimado:</span>
                            <div class="text-right">
                                <div class="text-xl font-extrabold text-slate-900">${{ number_format($this->totalUsd, 2) }} USD</div>
                                <div class="text-xs font-bold text-brand-primary">
                                    Bs. {{ number_format($this->totalUsd * $this->bcvRate, 2, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        <button type="button" wire:click="checkout"
                                class="w-full py-3 rounded-xl bg-brand-primary hover:bg-sky-600 text-white text-sm font-extrabold shadow-sm transition cursor-pointer">
                            Generar Pedido
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>