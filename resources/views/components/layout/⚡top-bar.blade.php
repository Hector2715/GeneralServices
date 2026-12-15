<?php

use App\Models\SystemSetting;
use App\Services\Currency\BcvRateService;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public float $bcvRate = 0;
    public int $cartCount = 0;
    public string $businessName = '';
    public string $businessCity = '';
    public string $businessTagline = '';
    public string $businessSchedule = '';
    public bool $isWorking = false;
    public string $statusLabel = 'Fuera de Servicio';

    public function mount(BcvRateService $rateService): void
    {
        $this->refreshHeaderData($rateService);
        $this->cartCount = app(\App\Services\Store\CartService::class)->count();
    }

    #[On('bcv-rate-updated')]
    #[On('settings-updated')]
    #[On('cart-updated')]
    public function refreshHeaderData(BcvRateService $rateService): void
    {
        $this->bcvRate = $rateService->getCurrentRate();
        $this->businessName = SystemSetting::getValue('business_name', 'General Service Morales');
        $this->businessCity = SystemSetting::getValue('business_city', 'Pariaguán');
        $this->businessTagline = SystemSetting::getValue('business_tagline', 'Refrigeración, Climatización, Electricidad, Plomería y Servicios Generales');
        $this->businessSchedule = SystemSetting::getValue('business_schedule', 'Lun-Sáb: 8:00 AM - 12:00 PM | 2:00 PM - 5:00 PM');
        $this->cartCount = app(\App\Services\Store\CartService::class)->count();
        
        $status = app(\App\Services\Schedule\ScheduleStatusService::class)->getStatus($this->businessSchedule);
        $this->isWorking = $status['is_working'];
        $this->statusLabel = $status['label'];
        }
};
?>

<header class="bg-brand-dark text-white border-b border-slate-800/90 sticky top-0 z-40 shadow-sm">
    {{-- Franja superior utilitaria: Tasa BCV, Horario y Acciones de Cuenta/Carrito --}}
    <div class="bg-brand-navy/90 border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-dark border border-sky-500/30">
                    <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                    <span class="text-slate-300">BCV:</span>
                    <strong class="text-white font-bold">
                        Bs. {{ number_format($bcvRate, 2, ',', '.') }} / USD
                    </strong>
                </div>

                <div class="hidden sm:inline-flex items-center gap-2 px-3 py-1 rounded-full border text-xs font-semibold
                    {{ $isWorking
                        ? 'bg-emerald-500/10 border-emerald-400/30 text-emerald-300'
                        : 'bg-amber-500/10 border-amber-400/30 text-amber-300' }}">
                    <span class="relative flex h-2.5 w-2.5">
                        @if ($isWorking)
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400"></span>
                        @else
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-amber-400"></span>
                        @endif
                    </span>
                    <span>{{ $statusLabel }}</span>
                    <span class="text-slate-400 font-normal">• {{ $businessSchedule }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.index') }}" wire:navigate
                           class="px-3 py-1 rounded-full bg-amber-500/15 text-amber-300 border border-amber-400/30 font-semibold hover:bg-amber-500/25 transition">
                            Panel Admin
                        </a>
                    @endif

                    @if (auth()->user()->isTechnician() || auth()->user()->isAdmin())
                        <a href="{{ route('technician.index') }}" wire:navigate
                           class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-400/30 font-semibold hover:bg-emerald-500/25 transition">
                            Zona Técnicos
                        </a>
                    @endif
                @endauth

                <a href="{{ route('account.index') }}" wire:navigate
                   class="px-3 py-1 rounded-full bg-brand-dark hover:bg-slate-800 border border-slate-700 text-slate-200 font-medium transition">
                    {{ auth()->check() ? auth()->user()->name : 'Mi Cuenta' }}
                </a>

                <button type="button" wire:click="$dispatch('toggle-cart')"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-primary hover:bg-sky-500 text-white font-bold transition cursor-pointer">
                    <span>Carrito</span>
                    <span class="px-1.5 py-0.2 text-[11px] rounded-full bg-amber-400 text-slate-950 font-extrabold">
                        {{ $cartCount }}
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- Cabecera principal: Marca + Navegación del Cliente --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <a href="{{ route('diagnostic.index') }}" wire:navigate class="flex items-center gap-3.5 group">
            <div class="w-11 h-11 rounded-xl bg-brand-primary group-hover:bg-sky-500 flex items-center justify-center shadow-sm transition shrink-0">
                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-lg sm:text-xl font-extrabold tracking-tight text-white">
                        {{ $businessName }}
                    </span>
                    <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-sky-500/15 text-sky-300 border border-sky-400/25">
                        {{ $businessCity }}
                    </span>
                </div>
                <p class="text-xs text-slate-400 line-clamp-1">{{ $businessTagline }}</p>
            </div>
        </a>

        <nav class="flex items-center gap-1.5 bg-brand-navy p-1.5 rounded-xl border border-slate-800 overflow-x-auto">
            <a href="{{ route('diagnostic.index') }}" wire:navigate
               class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold whitespace-nowrap transition
               {{ request()->routeIs('diagnostic.*') ? 'bg-brand-primary text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/80' }}">
                Diagnóstico Servicio
            </a>

            <a href="{{ route('catalog.index') }}" wire:navigate
               class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold whitespace-nowrap transition
               {{ request()->routeIs('catalog.*') ? 'bg-brand-primary text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/80' }}">
                Catálogo / Tienda
            </a>

            <a href="{{ route('advisor.index') }}" wire:navigate
               class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold whitespace-nowrap transition
               {{ request()->routeIs('advisor.*') ? 'bg-brand-primary text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/80' }}">
                Asesor IA
            </a>
        </nav>
    </div>
</header>