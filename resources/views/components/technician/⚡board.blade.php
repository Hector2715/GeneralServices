<?php

use App\Enums\DiagnosticStatus;
use App\Models\DiagnosticRequest;
use App\Services\Currency\BcvRateService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $filterStatus = 'active'; // active, completed, all

    // Modal de Reporte Técnico en Sitio
    public bool $reportModalOpen = false;
    public ?int $activeOrderId = null;
    public string $technicalReport = '';
    public ?float $finalAmountUsd = null;
    public string $orderStatus = 'in_progress';

    public function startVisit(int $orderId): void
    {
        $order = $this->findAuthorizedOrder($orderId);
        $order->update(['status' => DiagnosticStatus::InProgress]);
        session()->flash('tech_message', "Orden {$order->code} marcada En Proceso / Visita.");
    }

    public function openReportModal(int $orderId): void
    {
        $order = $this->findAuthorizedOrder($orderId);
        $this->activeOrderId = $order->id;
        $this->technicalReport = $order->technical_report ?? '';
        $this->finalAmountUsd = $order->final_amount_usd ? (float) $order->final_amount_usd : (float) $order->estimated_min_usd;
        $this->orderStatus = $order->status === DiagnosticStatus::Completed ? 'completed' : 'completed';
        $this->reportModalOpen = true;
    }

    public function saveTechnicalReport(): void
    {
        $this->validate([
            'technicalReport' => 'required|string|min:5|max:1000',
            'finalAmountUsd' => 'required|numeric|min:0',
            'orderStatus' => 'required|string',
        ], [
            'technicalReport.required' => 'Describe el diagnóstico realizado o los trabajos ejecutados.',
            'finalAmountUsd.required' => 'Indica el monto final acordado en USD.',
        ]);

        $order = $this->findAuthorizedOrder($this->activeOrderId);
        $order->update([
            'technical_report' => $this->technicalReport,
            'final_amount_usd' => $this->finalAmountUsd,
            'status' => DiagnosticStatus::from($this->orderStatus),
        ]);

        $this->reportModalOpen = false;
        $this->reset(['activeOrderId', 'technicalReport', 'finalAmountUsd']);
        session()->flash('tech_message', "Informe técnico de la orden {$order->code} guardado.");
    }

    private function findAuthorizedOrder(int $orderId): DiagnosticRequest
    {
        $query = DiagnosticRequest::where('id', $orderId);

        if (! Auth::user()->isAdmin()) {
            $query->where('technician_id', Auth::id());
        }

        return $query->firstOrFail();
    }

    #[Computed]
    public function orders()
    {
        $user = Auth::user();

        return DiagnosticRequest::with(['category', 'item', 'zone', 'technician'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('technician_id', $user->id))
            ->when($this->filterStatus === 'active', fn ($q) => $q->whereIn('status', [
                DiagnosticStatus::Assigned,
                DiagnosticStatus::InProgress,
                DiagnosticStatus::Pending,
            ]))
            ->when($this->filterStatus === 'completed', fn ($q) => $q->where('status', DiagnosticStatus::Completed))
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
    {{-- Cabecera Zona Técnicos --}}
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                Zona Técnicos • {{ auth()->user()->specialty ?? 'Operaciones de Campo' }}
            </span>
            <h2 class="text-2xl font-extrabold text-slate-900 mt-2">
                Órdenes de Servicio ({{ auth()->user()->name }})
            </h2>
            <p class="text-sm text-slate-500">Gestiona tus visitas técnicas, rutas GPS y reportes de reparación en Pariaguán.</p>
        </div>

        {{-- Filtros rápidos --}}
        <div class="flex gap-2 bg-slate-100 p-1.5 rounded-xl">
            <button type="button" wire:click="$set('filterStatus', 'active')"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer
                    {{ $filterStatus === 'active' ? 'bg-white text-brand-primary shadow-xs' : 'text-slate-600' }}">
                Activas / Pendientes
            </button>
            <button type="button" wire:click="$set('filterStatus', 'completed')"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer
                    {{ $filterStatus === 'completed' ? 'bg-white text-brand-primary shadow-xs' : 'text-slate-600' }}">
                Completadas
            </button>
            <button type="button" wire:click="$set('filterStatus', 'all')"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer
                    {{ $filterStatus === 'all' ? 'bg-white text-brand-primary shadow-xs' : 'text-slate-600' }}">
                Todas
            </button>
        </div>
    </div>

    @if (session('tech_message'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
            {{ session('tech_message') }}
        </div>
    @endif

    {{-- Lista de Tarjetas de Órdenes --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse ($this->orders as $order)
            @php
                $cleanPhone = preg_replace('/\D/', '', (string) $order->customer_phone);
                if (str_starts_with($cleanPhone, '0')) {
                    $cleanPhone = '58' . substr($cleanPhone, 1);
                }
                $mapsUrl = ($order->latitude && $order->longitude)
                    ? "https://www.google.com/maps?q={$order->latitude},{$order->longitude}"
                    : "https://www.google.com/maps/search/?api=1&query=" . urlencode(($order->zone?->city ?? 'Pariaguán') . ' ' . ($order->zone?->zone_name ?? '') . ' ' . $order->address_details);
            @endphp

            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-extrabold text-brand-primary text-sm">{{ $order->code }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $order->status->badgeColor() }}">
                            {{ $order->status->label() }}
                        </span>
                    </div>

                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900">
                            {{ $order->item?->name ?? $order->custom_service_text }}
                        </h3>
                        @if (auth()->user()->isAdmin())
                            <p class="text-xs font-semibold text-amber-700">
                                Asignado a: {{ $order->technician?->name ?? 'Sin técnico asignado' }}
                            </p>
                        @endif
                    </div>

                    {{-- Fallas reportadas --}}
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70 text-xs space-y-1.5">
                        @if ($order->selected_issues_list->isNotEmpty())
                            <div class="font-bold text-slate-700">Fallas reportadas:</div>
                            <ul class="list-disc list-inside text-slate-600">
                                @foreach ($order->selected_issues_list as $iss)
                                    <li>{{ $iss->name }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($order->custom_issue_description)
                            <div class="text-slate-700">
                                <strong>Detalle cliente:</strong> {{ $order->custom_issue_description }}
                            </div>
                        @endif
                    </div>

                    {{-- Ubicación y Cliente --}}
                    <div class="text-xs space-y-1 text-slate-600">
                        <div><strong>Cliente:</strong> {{ $order->customer_name }} ({{ $order->customer_phone }})</div>
                        <div><strong>Sector:</strong> {{ $order->zone?->zone_name ?? 'No especificado' }}</div>
                        <div><strong>Dirección:</strong> {{ $order->address_details }}</div>
                    </div>

                    {{-- Presupuesto / Monto Final --}}
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">
                            {{ $order->final_amount_usd ? 'Monto Final Acordado:' : 'Presupuesto Preliminar:' }}
                        </span>
                        <div class="text-right">
                            <span class="font-extrabold text-slate-900 text-sm">
                                @if ($order->final_amount_usd)
                                    ${{ number_format($order->final_amount_usd, 2) }} USD
                                @else
                                    ${{ number_format($order->estimated_min_usd, 2) }} – ${{ number_format($order->estimated_max_usd, 2) }} USD
                                @endif
                            </span>
                            <span class="block text-[11px] text-slate-500">
                                Bs. {{ number_format(($order->final_amount_usd ?? $order->estimated_min_usd) * $this->bcvRate, 2, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    @if ($order->technical_report)
                        <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs text-emerald-900">
                            <strong>Informe Técnico:</strong> {{ $order->technical_report }}
                        </div>
                    @endif
                </div>

                {{-- Botones de Acción Rápida en Campo --}}
                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ $mapsUrl }}" target="_blank"
                           class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold text-center transition">
                            Abrir Mapa / GPS
                        </a>
                        <a href="https://wa.me/{{ $cleanPhone }}" target="_blank"
                           class="py-2 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold text-center transition">
                            WhatsApp Cliente
                        </a>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        @if ($order->status !== \App\Enums\DiagnosticStatus::InProgress && $order->status !== \App\Enums\DiagnosticStatus::Completed)
                            <button type="button" wire:click="startVisit({{ $order->id }})"
                                    class="py-2.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition cursor-pointer">
                                Iniciar Visita
                            </button>
                        @endif

                        <button type="button" wire:click="openReportModal({{ $order->id }})"
                                class="{{ ($order->status === \App\Enums\DiagnosticStatus::InProgress || $order->status === \App\Enums\DiagnosticStatus::Completed) ? 'col-span-2' : '' }} py-2.5 px-3 rounded-xl bg-brand-primary hover:bg-sky-600 text-white text-xs font-bold transition cursor-pointer">
                            {{ $order->status === \App\Enums\DiagnosticStatus::Completed ? 'Editar Informe / Monto' : 'Reportar y Finalizar' }}
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 bg-white p-10 rounded-2xl border border-slate-200 text-center text-sm text-slate-500">
                No tienes órdenes de servicio en esta categoría por el momento.
            </div>
        @endforelse
    </div>

    {{-- MODAL DE INFORME TÉCNICO Y CIERRE DE ORDEN --}}
    @if ($reportModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
            <form wire:submit="saveTechnicalReport" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200 space-y-4">
                <h3 class="text-lg font-extrabold text-slate-900">Reporte Técnico de Campo</h3>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Diagnóstico y Trabajo Realizado *</label>
                    <textarea wire:model="technicalReport" rows="4"
                              placeholder="Ej. Se reemplazó capacitor de arranque de 35uF, se realizó limpieza de condensador y se verificó presión de gas R410A (120 PSI)."
                              class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                    @error('technicalReport') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Monto Final del Servicio (USD) *</label>
                        <input type="number" step="0.01" wire:model="finalAmountUsd"
                               class="w-full rounded-xl border-slate-300 text-sm font-bold">
                        @error('finalAmountUsd') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Estado de la Orden *</label>
                        <select wire:model="orderStatus" class="w-full rounded-xl border-slate-300 text-sm font-semibold">
                            <option value="in_progress">En Proceso (Pendiente repuesto)</option>
                            <option value="completed">Completado y Entregado</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                    <button type="button" wire:click="$set('reportModalOpen', false)"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-brand-primary text-white text-xs font-bold hover:bg-sky-600 cursor-pointer">
                        Guardar Informe Técnico
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>