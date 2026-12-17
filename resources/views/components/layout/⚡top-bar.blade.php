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

<header x-data="{ open: false }" class="bg-brand-dark text-white border-b border-slate-800/90 sticky top-0 z-40 shadow-sm w-full max-w-full overflow-x-clip">
    <div class="w-full max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2 flex items-center justify-between gap-1.5 sm:gap-2 min-w-0">

        {{-- Marca --}}
        <a href="{{ route('diagnostic.index') }}" wire:navigate class="flex items-center gap-2 group min-w-0 flex-1 lg:flex-initial lg:shrink-0">
            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-brand-primary group-hover:bg-sky-500 flex items-center justify-center shadow-sm transition shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="text-xs sm:text-base lg:text-[17px] font-extrabold tracking-tight text-white truncate block">
                        {{ $businessName }}
                    </span>
                    <span class="hidden xl:inline-flex px-2 py-0.5 text-[10px] font-bold rounded-full bg-sky-500/15 text-sky-300 border border-sky-400/25 shrink-0">
                        {{ $businessCity }}
                    </span>
                </div>
                <p class="hidden xl:block text-[11px] text-slate-400 truncate max-w-[240px]">
                    {{ $businessTagline }}
                </p>
            </div>
        </a>

        {{-- Navegación principal en PC / Laptop --}}
        <nav class="hidden lg:flex items-center gap-1 bg-brand-navy p-1 rounded-lg border border-slate-800 shrink-0">
            <a href="{{ route('diagnostic.index') }}" wire:navigate
               class="px-3 py-1.5 rounded-md text-xs font-bold whitespace-nowrap transition
               {{ request()->routeIs('diagnostic.*') ? 'bg-brand-primary text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/80' }}">
                Diagnóstico
            </a>

            <a href="{{ route('catalog.index') }}" wire:navigate
               class="px-3 py-1.5 rounded-md text-xs font-bold whitespace-nowrap transition
               {{ request()->routeIs('catalog.*') ? 'bg-brand-primary text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/80' }}">
                Catálogo
            </a>

            <a href="{{ route('advisor.index') }}" wire:navigate
               class="px-3 py-1.5 rounded-md text-xs font-bold whitespace-nowrap transition
               {{ request()->routeIs('advisor.*') ? 'bg-brand-primary text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/80' }}">
                Asesor IA
            </a>
        </nav>

        {{-- Utilidades compactas en PC / Laptop --}}
        <div class="hidden lg:flex items-center gap-1.5 text-xs shrink-0">
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-brand-navy border border-sky-500/30 whitespace-nowrap">
                <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                <span class="text-slate-400">BCV:</span>
                <strong class="text-white font-bold">Bs. {{ number_format($bcvRate, 2, ',', '.') }}</strong>
            </div>

            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-semibold whitespace-nowrap
                {{ $isWorking
                    ? 'bg-emerald-500/10 border-emerald-400/30 text-emerald-300'
                    : 'bg-amber-500/10 border-amber-400/30 text-amber-300' }}"
                 title="{{ $businessSchedule }}">
                <span class="relative flex h-2 w-2 shrink-0">
                    @if ($isWorking)
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                    @else
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-400"></span>
                    @endif
                </span>
                <span>{{ $statusLabel }}</span>
            </div>

            @auth
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.index') }}" wire:navigate
                       class="px-2.5 py-1.5 rounded-lg bg-amber-500/15 text-amber-300 border border-amber-400/30 font-semibold hover:bg-amber-500/25 whitespace-nowrap transition">
                        Admin
                    </a>
                @endif

                @if (auth()->user()->isTechnician() || auth()->user()->isAdmin())
                    <a href="{{ route('technician.index') }}" wire:navigate
                       class="px-2.5 py-1.5 rounded-lg bg-emerald-500/15 text-emerald-300 border border-emerald-400/30 font-semibold hover:bg-emerald-500/25 whitespace-nowrap transition">
                        Técnicos
                    </a>
                @endif
            @endauth

            <a href="{{ route('account.index') }}" wire:navigate
               class="px-2.5 py-1.5 rounded-lg bg-brand-navy hover:bg-slate-800 border border-slate-700 text-slate-200 font-medium whitespace-nowrap transition max-w-[125px] truncate">
                {{ auth()->check() ? auth()->user()->name : 'Mi Cuenta' }}
            </a>

            <button type="button" wire:click="$dispatch('toggle-cart')"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-brand-primary hover:bg-sky-500 text-white font-bold whitespace-nowrap transition cursor-pointer">
                <span>Carrito</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-amber-400 text-slate-950 font-extrabold leading-none">
                    {{ $cartCount }}
                </span>
            </button>
        </div>

        {{-- Controles rápidos móvil: Carrito + Hamburguesa --}}
        <div class="flex lg:hidden items-center gap-1.5 shrink-0">
            <button type="button" wire:click="$dispatch('toggle-cart')"
                    class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg bg-brand-primary hover:bg-sky-500 text-white text-[11px] font-bold leading-none whitespace-nowrap shrink-0 transition cursor-pointer">
                <span>Carrito</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-amber-400 text-slate-950 font-extrabold leading-none">
                    {{ $cartCount }}
                </span>
            </button>

            <button type="button"
                    @click="open = !open"
                    :aria-expanded="open"
                    aria-label="Abrir menú"
                    class="inline-flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-brand-navy hover:bg-slate-800 border border-slate-700 text-slate-200 shrink-0 cursor-pointer">
                <svg x-show="!open" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg x-show="open" x-cloak class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Menú Desplegable Móvil --}}
    <div x-show="open" x-cloak @click.outside="open = false"
         class="lg:hidden border-t border-slate-800 bg-brand-navy px-3 sm:px-6 py-3 space-y-3 text-xs w-full max-w-full">

        <nav class="flex flex-col gap-1.5">
            <a href="{{ route('diagnostic.index') }}" wire:navigate @click="open = false"
               class="px-3.5 py-2.5 rounded-lg font-bold transition
               {{ request()->routeIs('diagnostic.*') ? 'bg-brand-primary text-white' : 'bg-brand-dark/80 text-slate-200 hover:bg-slate-800' }}">
                Diagnóstico Servicio
            </a>

            <a href="{{ route('catalog.index') }}" wire:navigate @click="open = false"
               class="px-3.5 py-2.5 rounded-lg font-bold transition
               {{ request()->routeIs('catalog.*') ? 'bg-brand-primary text-white' : 'bg-brand-dark/80 text-slate-200 hover:bg-slate-800' }}">
                Catálogo / Tienda
            </a>

            <a href="{{ route('advisor.index') }}" wire:navigate @click="open = false"
               class="px-3.5 py-2.5 rounded-lg font-bold transition
               {{ request()->routeIs('advisor.*') ? 'bg-brand-primary text-white' : 'bg-brand-dark/80 text-slate-200 hover:bg-slate-800' }}">
                Asesor IA
            </a>
        </nav>

        <div class="space-y-1.5 pt-2 border-t border-slate-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-brand-dark border border-sky-500/30">
                    <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                    <span class="text-slate-300">BCV:</span>
                    <strong class="text-white font-bold">Bs. {{ number_format($bcvRate, 2, ',', '.') }}</strong>
                </span>

                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border font-semibold
                    {{ $isWorking
                        ? 'bg-emerald-500/10 border-emerald-400/30 text-emerald-300'
                        : 'bg-amber-500/10 border-amber-400/30 text-amber-300' }}">
                    <span class="w-2 h-2 rounded-full {{ $isWorking ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                    <span>{{ $statusLabel }}</span>
                </span>
            </div>
            <p class="text-[11px] text-slate-400 leading-snug break-words">
                {{ $businessCity }} • {{ $businessSchedule }}
            </p>
        </div>

        <div class="flex flex-col gap-1.5 pt-2 border-t border-slate-800">
            @auth
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.index') }}" wire:navigate @click="open = false"
                       class="px-3.5 py-2 rounded-lg bg-amber-500/15 text-amber-300 border border-amber-400/30 font-semibold text-center">
                        Panel Admin
                    </a>
                @endif

                @if (auth()->user()->isTechnician() || auth()->user()->isAdmin())
                    <a href="{{ route('technician.index') }}" wire:navigate @click="open = false"
                       class="px-3.5 py-2 rounded-lg bg-emerald-500/15 text-emerald-300 border border-emerald-400/30 font-semibold text-center">
                        Zona Técnicos
                    </a>
                @endif
            @endauth

            <a href="{{ route('account.index') }}" wire:navigate @click="open = false"
               class="px-3.5 py-2 rounded-lg bg-brand-dark hover:bg-slate-800 border border-slate-700 text-slate-200 font-medium text-center truncate">
                {{ auth()->check() ? auth()->user()->name : 'Mi Cuenta' }}
            </a>
        </div>
    </div>
</header>