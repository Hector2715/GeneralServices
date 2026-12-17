<?php

use App\Models\SystemSetting;
use App\Services\Currency\BcvRateService;
use App\Services\Schedule\ScheduleStatusService;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public float $bcvRate = 0;
    public string $businessSchedule = '';
    public bool $isWorking = false;
    public string $statusLabel = 'Fuera de Servicio';
    public string $whatsappDisplay = '';
    public string $whatsappUrl = '#';

    public function mount(BcvRateService $rateService, ScheduleStatusService $scheduleService): void
    {
        $this->refreshFooterData($rateService, $scheduleService);
    }

    #[On('bcv-rate-updated')]
    public function refreshFooterData(BcvRateService $rateService, ScheduleStatusService $scheduleService): void
    {
        $this->bcvRate = $rateService->getCurrentRate();
        $this->businessSchedule = (string) SystemSetting::getValue(
            'business_schedule',
            'Lun-Sáb: 8:00 AM - 5:00 PM'
        );

        $status = $scheduleService->getStatus($this->businessSchedule);
        $this->isWorking = $status['is_working'];
        $this->statusLabel = $status['label'];

        $rawPhone = (string) SystemSetting::getValue('whatsapp_number', '04248661573');
        $this->whatsappDisplay = $rawPhone;

        $digits = preg_replace('/\D/', '', $rawPhone);
        if (str_starts_with($digits, '0')) {
            $digits = '58' . substr($digits, 1);
        } elseif ($digits !== '' && ! str_starts_with($digits, '58')) {
            $digits = '58' . $digits;
        }

        $text = urlencode('Hola General Service Morales, necesito información desde Pariaguán.');
        $this->whatsappUrl = $digits !== '' ? "https://wa.me/{$digits}?text={$text}" : '#';
    }
};
?>

<footer wire:poll.60s="refreshFooterData" class="bg-slate-950 text-slate-300 border-t border-slate-800 mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8">

            {{-- Identidad y Ubicación --}}
            <div class="md:col-span-5 space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white p-0.5 flex items-center justify-center shadow-sm ring-1 ring-white/15 group-hover:ring-sky-400/50 transition shrink-0 overflow-hidden">
                        <img src="{{ asset('images/logo-1.jpg') }}"
                        alt="General Service Morales"
                        class="w-full h-full">
                    </div>
                    <div>
                        <h3 class="text-white font-extrabold text-base tracking-tight">General Service Morales</h3>
                        <p class="text-xs text-slate-400">Refrigeración, Electricidad y Servicios Generales • Pariaguán, Anzoátegui</p>
                    </div>
                </div>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Diagnóstico técnico transparente, cotizaciones claras en USD y Bolívares (BCV) y venta de repuestos seleccionados para hogares y comercios en Pariaguán y zonas cercanas.
                </p>
            </div>

            {{-- Navegación Rápida --}}
            <div class="md:col-span-3 space-y-2.5">
                <h4 class="text-xs font-extrabold uppercase tracking-wider text-white">Navegación</h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('diagnostic.index') }}" wire:navigate class="hover:text-white transition">Diagnóstico Técnico</a></li>
                    <li><a href="{{ route('catalog.index') }}" wire:navigate class="hover:text-white transition">Catálogo de Repuestos</a></li>
                    <li><a href="{{ route('advisor.index') }}" wire:navigate class="hover:text-white transition">Asesor IA</a></li>
                    @auth
                        <li><a href="{{ route('account.index') }}" wire:navigate class="hover:text-white transition">Mis Solicitudes</a></li>
                    @endauth
                </ul>
            </div>

            {{-- Horario, Contacto y Tasa --}}
            <div class="md:col-span-4 space-y-3">
                <h4 class="text-xs font-extrabold uppercase tracking-wider text-white">Estado y Contacto</h4>

                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full border text-xs font-semibold
                    {{ $isWorking
                        ? 'bg-emerald-500/10 border-emerald-400/30 text-emerald-300'
                        : 'bg-amber-500/10 border-amber-400/30 text-amber-300' }}">
                    <span class="relative flex h-2.5 w-2.5 shrink-0">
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

                <div class="text-xs text-slate-400 space-y-1">
                    <div>Tasa BCV activa: <strong class="text-sky-400">Bs. {{ number_format($bcvRate, 2, ',', '.') }} / USD</strong></div>
                    @if ($whatsappUrl !== '#')
                        <div>
                            WhatsApp directo:
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="text-emerald-400 hover:underline font-semibold">
                                {{ $whatsappDisplay }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-8 pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <span>© {{ date('Y') }} General Service Morales. Todos los derechos reservados. Desarrollado por  <a href="https://www.refriexpress.com.ve" target="_blank" rel="noopener noreferrer" class="text-emerald-400 hover:underline font-semibold">MejiasDev.</a> </span>
            <span>Pariaguán, Estado Anzoátegui, Venezuela</span>
        </div>
    </div>
</footer>