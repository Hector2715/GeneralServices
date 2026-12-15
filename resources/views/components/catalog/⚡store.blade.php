<?php

use App\Models\Product;
use App\Models\ServiceCategory;
use App\Services\Currency\BcvRateService;
use App\Services\Store\CartService;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $search = '';
    public ?int $selectedCategoryId = null;

    public function addToCart(int $productId, CartService $cart): void
    {
        $cart->add($productId, 1);
        $this->dispatch('cart-updated');
        session()->flash('catalog_added', 'Producto agregado al carrito.');
    }

    #[Computed]
    public function categories()
    {
        return ServiceCategory::where('is_active', true)->orderBy('sort_order')->get();
    }

    #[Computed]
    public function products()
    {
        return Product::with('category')
            ->where('is_active', true)
            ->when($this->selectedCategoryId, fn ($q) => $q->where('service_category_id', $this->selectedCategoryId))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', "%{$this->search}%")
                        ->orWhere('brand', 'like', "%{$this->search}%")
                        ->orWhere('sku', 'like', "%{$this->search}%");
                });
            })
            ->latest()
            ->get();
    }

    #[Computed]
    public function bcvRate(): float
    {
        return app(BcvRateService::class)->getCurrentRate();
    }
};
?>

<div class="space-y-6">
    {{-- Cabecera de la Tienda --}}
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 rounded-lg bg-sky-100 text-brand-primary text-xs font-bold">
                Repuestos y Materiales • Pariaguán
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-2">Catálogo de Productos</h2>
            <p class="text-sm text-slate-500">Precios actualizados automáticamente a la tasa BCV del día.</p>
        </div>

        <div class="w-full lg:w-80">
            <input type="text" wire:model.live.debounce.300ms="search"
                   placeholder="Buscar capacitor, gas, breaker, bomba..."
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-brand-primary focus:ring-brand-primary">
        </div>
    </div>

    @if (session('catalog_added'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between">
            <span>{{ session('catalog_added') }}</span>
            <button type="button" wire:click="$dispatch('toggle-cart')" class="underline cursor-pointer">Ver Carrito →</button>
        </div>
    @endif

    {{-- Filtro de Categorías --}}
    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="$set('selectedCategoryId', null)"
                class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold border transition cursor-pointer
                {{ is_null($selectedCategoryId) ? 'bg-brand-dark text-white border-brand-dark' : 'bg-white text-slate-600 border-slate-200' }}">
            Todos
        </button>
        @foreach ($this->categories as $cat)
            <button type="button" wire:click="$set('selectedCategoryId', {{ $cat->id }})"
                    class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold border transition cursor-pointer
                    {{ $selectedCategoryId === $cat->id ? 'bg-brand-dark text-white border-brand-dark' : 'bg-white text-slate-600 border-slate-200' }}">
                {{ $cat->name }}
            </button>
        @endforeach
    </div>

    {{-- Cuadrícula de Productos --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($this->products as $product)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-md bg-sky-50 text-brand-primary text-[11px] font-extrabold uppercase">
                            {{ $product->category?->name ?? 'General' }}
                        </span>
                        <span class="text-[11px] font-bold {{ $product->stock > 0 ? 'text-emerald-600' : 'text-rose-500' }}">
                            {{ $product->stock > 0 ? "Disponible ({$product->stock})" : 'Agotado' }}
                        </span>
                    </div>

                    <h3 class="text-lg font-extrabold text-slate-900">{{ $product->name }}</h3>

                    @if ($product->brand)
                        <p class="text-xs font-semibold text-slate-400">Marca: {{ $product->brand }}</p>
                    @endif

                    @if ($product->description)
                        <p class="text-xs text-slate-500 line-clamp-2">{{ $product->description }}</p>
                    @endif
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-xl font-extrabold text-slate-900">
                            ${{ number_format($product->price_usd, 2) }} <span class="text-xs font-normal text-slate-400">USD</span>
                        </div>
                        <div class="text-xs font-bold text-brand-primary">
                            Bs. {{ number_format($product->price_usd * $this->bcvRate, 2, ',', '.') }}
                        </div>
                    </div>

                    <button type="button"
                            wire:click="addToCart({{ $product->id }})"
                            @disabled($product->stock <= 0)
                            class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer
                            {{ $product->stock > 0 ? 'bg-brand-primary hover:bg-sky-600 text-white shadow-xs' : 'bg-slate-100 text-slate-400 cursor-not-allowed' }}">
                        + Agregar
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-12 rounded-2xl border border-slate-200 text-center text-sm text-slate-500">
                No se encontraron productos disponibles con ese criterio.
            </div>
        @endforelse
    </div>
</div>