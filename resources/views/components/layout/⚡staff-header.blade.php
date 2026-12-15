<?php

use App\Enums\UserRole;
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
        $this->refreshStaffData($rateService);
    }

    #[On('bcv-rate-updated')]
    public function refreshStaffData(BcvRateService $rateService): void
    {
        $this->bcvRate = $rateService->getCurrentRate();
        $this->pendingCount = DiagnosticRequest::whereIn('status', ['pending', 'assigned', 'in_progress'])->count();
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        $this->redirect(route('diagnostic.index'), navigate: true);
    }
};
?>

<header class="bg-slate-950 text-white border-b border-slate-800 sticky top-0 z-40 shadow-md">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex flex-col md:flex-row md:items-center md:justify-between gap-3">

        {{-- Identidad Operativa --}}
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl {{ auth()->user()?->isAdmin() ? 'bg-amber-500 text-slate-950' : 'bg-emerald-500 text-slate-950' }} flex items-center justify-center font-black shadow-sm shrink-0">
                    GSM
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-base tracking-tight">General Service Morales</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase
                            {{ auth()->user()?->isAdmin() ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' }}">
                            {{ auth()->user()?->isAdmin() ? 'Modo Administrador' : 'Modo Técnico' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">
                        Operador: <strong class="text-slate-200">{{ auth()->user()?->name }}</strong>
                        @if (auth()->user()?->specialty)
                            • {{ auth()->user()->specialty }}
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- Indicadores Rápidos y Navegación Interna --}}
        <div class="flex flex-wrap items-center gap-2 text-xs">
            {{-- Tasa BCV --}}
            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800">
                <span class="text-slate-400">Tasa BCV:</span>
                <strong class="text-sky-400 font-bold">Bs. {{ number_format($bcvRate, 2, ',', '.') }}</strong>
            </div>

            {{-- Órdenes Activas --}}
            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800">
                <span class="text-slate-400">Órdenes activas:</span>
                <strong class="text-amber-300 font-bold">{{ $pendingCount }}</strong>
            </div>

            {{-- Switch entre Panel Admin y Zona Técnicos --}}
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin.index') }}" wire:navigate
                   class="px-3 py-1.5 rounded-lg font-bold transition
                   {{ request()->routeIs('admin.*') ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-200 hover:bg-slate-700' }}">
                    Panel Admin
                </a>
            @endif

            <a href="{{ route('technician.index') }}" wire:navigate
               class="px-3 py-1.5 rounded-lg font-bold transition
               {{ request()->routeIs('technician.*') ? 'bg-emerald-500 text-slate-950' : 'bg-slate-800 text-slate-200 hover:bg-slate-700' }}">
                Zona Técnicos
            </a>

            {{-- Ver Portal Cliente --}}
            <a href="{{ route('diagnostic.index') }}" wire:navigate
               class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-300 font-semibold transition">
                Vista Cliente ↗
            </a>

            {{-- Cerrar Sesión --}}
            <button type="button" wire:click="logout"
                    class="px-3 py-1.5 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-rose-300 font-bold transition cursor-pointer">
                Salir
            </button>
        </div>
    </div>
</header>