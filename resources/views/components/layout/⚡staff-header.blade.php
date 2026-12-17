<?php

use App\Models\DiagnosticRequest;
use App\Services\Currency\BcvRateService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public float $bcvRate = 0;
    public int $pendingCount = 0;

    public function mount(BcvRateService $rateService): void
    {
        $this->refreshHeaderData($rateService);
    }

    #[On('bcv-rate-updated')]
    #[On('settings-updated')]
    #[On('diagnostic-updated')]
    public function refreshHeaderData(BcvRateService $rateService): void
    {
        $this->bcvRate = $rateService->getCurrentRate();

        // Ajusta los estados según los valores que uses en DiagnosticRequest
        $this->pendingCount = DiagnosticRequest::whereNotIn('status', ['completed', 'cancelled'])->count();
    }

    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return $this->redirect(route('account.index'), navigate: true);
    }
};
?>

<header x-data="{ open: false }" class="bg-slate-950 text-white border-b border-slate-800 sticky top-0 z-40 shadow-md w-full max-w-full overflow-x-hidden">
    <div class="w-full max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2 flex items-center justify-between gap-2 min-w-0">

        {{-- Identidad Operativa --}}
        <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-white p-0.5 flex items-center justify-center shadow-sm ring-2 {{ auth()->user()?->isAdmin() ? 'ring-amber-500/70' : 'ring-emerald-500/70' }} shrink-0 overflow-hidden">
                <img src="{{ asset('images/logo-1.jpg') }}"
                     alt="General Service Morales"
                     class="w-full h-full object-contain rounded-xl">
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="font-extrabold text-xs sm:text-base tracking-tight truncate block">
                        General Service Morales
                    </span>
                    <span class="inline-flex px-1.5 sm:px-2 py-0.5 rounded-full text-[9px] sm:text-[10px] font-extrabold uppercase shrink-0
                        {{ auth()->user()?->isAdmin() ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' }}">
                        {{ auth()->user()?->isAdmin() ? 'Admin' : 'Técnico' }}
                    </span>
                </div>
                <p class="text-[10px] sm:text-xs text-slate-400 truncate">
                    Operador: <strong class="text-slate-200">{{ auth()->user()?->name }}</strong>
                    @if (auth()->user()?->specialty)
                        <span class="hidden md:inline">• {{ auth()->user()->specialty }}</span>
                    @endif
                </p>
            </div>
        </div>

        {{-- Escritorio: Indicadores y Navegación --}}
        <div class="hidden lg:flex items-center gap-2 text-xs shrink-0">
            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800 whitespace-nowrap">
                <span class="text-slate-400">BCV:</span>
                <strong class="text-sky-400 font-bold">Bs. {{ number_format($bcvRate, 2, ',', '.') }}</strong>
            </div>

            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800 whitespace-nowrap">
                <span class="text-slate-400">Órdenes:</span>
                <strong class="text-amber-300 font-bold">{{ $pendingCount }}</strong>
            </div>

            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin.index') }}" wire:navigate
                   class="px-3 py-1.5 rounded-lg font-bold whitespace-nowrap transition
                   {{ request()->routeIs('admin.*') ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-200 hover:bg-slate-700' }}">
                    Panel Admin
                </a>
            @endif

            <a href="{{ route('technician.index') }}" wire:navigate
               class="px-3 py-1.5 rounded-lg font-bold whitespace-nowrap transition
               {{ request()->routeIs('technician.*') ? 'bg-emerald-500 text-slate-950' : 'bg-slate-800 text-slate-200 hover:bg-slate-700' }}">
                Zona Técnicos
            </a>

            <a href="{{ route('diagnostic.index') }}" wire:navigate
               class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-300 font-semibold whitespace-nowrap transition">
                Vista Cliente ↗
            </a>

            <button type="button" wire:click="logout"
                    class="px-3 py-1.5 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-rose-300 font-bold whitespace-nowrap transition cursor-pointer">
                Salir
            </button>
        </div>

        {{-- Móvil / Tablet: Botón Hamburguesa --}}
        <button type="button"
                @click="open = !open"
                :aria-expanded="open"
                aria-label="Abrir menú de navegación"
                class="lg:hidden inline-flex items-center justify-center w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 shrink-0 transition cursor-pointer">
            <svg x-show="!open" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <svg x-show="open" x-cloak class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Panel Desplegable Móvil / Tablet con transición suave --}}
    <div x-show="open"
         x-cloak
         @click.outside="open = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="lg:hidden border-t border-slate-800 bg-slate-900/95 px-3 sm:px-6 py-3 space-y-3 text-xs w-full max-w-full">

        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-extrabold uppercase shrink-0
                {{ auth()->user()?->isAdmin() ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' }}">
                {{ auth()->user()?->isAdmin() ? 'Modo Administrador' : 'Modo Técnico' }}
            </span>
            @if (auth()->user()?->specialty)
                <span class="text-[11px] text-slate-400 break-words">{{ auth()->user()->specialty }}</span>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between gap-2 min-w-0">
                <span class="text-slate-400 shrink-0">Tasa BCV</span>
                <strong class="text-sky-400 font-bold truncate">Bs. {{ number_format($bcvRate, 2, ',', '.') }}</strong>
            </div>
            <div class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between gap-2 min-w-0">
                <span class="text-slate-400 shrink-0">Órdenes activas</span>
                <strong class="text-amber-300 font-bold truncate">{{ $pendingCount }}</strong>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin.index') }}" wire:navigate @click="open = false"
                   class="px-3.5 py-2.5 rounded-lg font-bold text-center transition
                   {{ request()->routeIs('admin.*') ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-200 hover:bg-slate-700' }}">
                    Panel Admin
                </a>
            @endif

            <a href="{{ route('technician.index') }}" wire:navigate @click="open = false"
               class="px-3.5 py-2.5 rounded-lg font-bold text-center transition
               {{ request()->routeIs('technician.*') ? 'bg-emerald-500 text-slate-950' : 'bg-slate-800 text-slate-200 hover:bg-slate-700' }}">
                Zona Técnicos
            </a>

            <a href="{{ route('diagnostic.index') }}" wire:navigate @click="open = false"
               class="px-3.5 py-2.5 rounded-lg bg-slate-950 hover:bg-slate-800 border border-slate-700 text-slate-200 font-semibold text-center transition">
                Vista Cliente ↗
            </a>

            <button type="button" wire:click="logout"
                    class="px-3.5 py-2.5 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-rose-300 font-bold text-center transition cursor-pointer">
                Salir
            </button>
        </div>
    </div>
</header>