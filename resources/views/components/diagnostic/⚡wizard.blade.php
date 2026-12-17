<?php

use App\Models\DiagnosticRequest;
use App\Models\ServiceCategory;
use App\Models\ServiceIssue;
use App\Models\ServiceItem;
use App\Models\ServiceZone;
use App\Models\SystemSetting;
use App\Services\Currency\BcvRateService;
use App\Services\Diagnostic\DiagnosticQuoteService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url(as: 'step', history: true)]
    public int $step = 1;

    // Paso 1: Rubro, Equipo o Servicio Personalizado
    public ?int $selectedCategoryId = null;
    public ?int $selectedItemId = null;
    public bool $isCustomService = false;
    public string $customServiceText = '';

    // Paso 2: Fallas del catálogo + Descripción libre
    public array $selectedIssueIds = [];
    public string $customIssueDescription = '';

    // Paso 3: Ubicación y Contacto
    public ?int $selectedZoneId = null;
    public string $addressDetails = '';
    public ?float $latitude = null;
    public ?float $longitude = null;
    public string $customerName = '';
    public string $customerPhone = '';

    // Paso 4: Ticket creado
    public ?DiagnosticRequest $createdRequest = null;

    public function mount(): void
    {
        if (auth()->check()) {
            $this->customerName = auth()->user()->name ?? '';
            $this->customerPhone = auth()->user()->phone ?? '';
        }
    }

    // ==================== ACCIONES PASO 1 ====================
    public function filterByCategory(?int $categoryId): void
    {
        $this->selectedCategoryId = $categoryId;
    }

    public function selectServiceItem(int $itemId): void
    {
        $item = ServiceItem::findOrFail($itemId);
        $this->selectedItemId = $item->id;
        $this->selectedCategoryId = $item->service_category_id;
        $this->isCustomService = false;
        $this->customServiceText = '';
        $this->selectedIssueIds = [];
        $this->step = 2;
    }

    public function enableCustomService(): void
    {
        $this->isCustomService = true;
        $this->selectedItemId = null;
        $this->selectedIssueIds = [];
    }

    public function confirmCustomServiceAndNext(): void
    {
        $this->validate([
            'customServiceText' => 'required|string|min:4|max:180',
        ], [
            'customServiceText.required' => 'Por favor describe brevemente el servicio o equipo que necesitas revisar.',
        ]);

        $this->step = 2;
    }

    // ==================== ACCIONES PASO 2 ====================
    public function toggleIssue(int $issueId): void
    {
        if (in_array($issueId, $this->selectedIssueIds)) {
            $this->selectedIssueIds = array_values(array_diff($this->selectedIssueIds, [$issueId]));
        } else {
            $this->selectedIssueIds[] = $issueId;
        }
    }

    public function goToStep3(): void
    {
        if ($this->isCustomService || empty($this->availableIssues)) {
            $this->validate([
                'customIssueDescription' => 'required|string|min:5|max:600',
            ], [
                'customIssueDescription.required' => 'Por favor detalla la falla o el trabajo que requieres.',
            ]);
        } else {
            if (empty($this->selectedIssueIds) && trim($this->customIssueDescription) === '') {
                $this->addError('issue_selection', 'Selecciona al menos una falla de la lista o descríbela en el cuadro de texto.');
                return;
            }
        }

        $this->step = 3;
    }

    // ==================== ACCIONES PASO 3 ====================
    public function setGpsCoordinates(float $lat, float $lng): void
    {
        $this->latitude = $lat;
        $this->longitude = $lng;
    }

    public function goToStep4(): void
    {
        $this->validate([
            'selectedZoneId' => 'nullable|exists:service_zones,id',
            'addressDetails' => 'required|string|min:5|max:300',
            'customerName' => 'required|string|min:3|max:100',
            'customerPhone' => 'required|string|min:7|max:25',
        ], [
            'addressDetails.required' => 'Indica tu dirección o punto de referencia para la visita.',
            'customerName.required' => 'Ingresa tu nombre para identificar la solicitud.',
            'customerPhone.required' => 'Ingresa un número de teléfono o WhatsApp de contacto.',
        ]);

        $this->step = 4;
    }

    // ==================== ACCIÓN FINAL (PASO 4) ====================
    public function submitDiagnostic(DiagnosticQuoteService $quoteService): void
    {
        // Re-validamos justo antes de guardar para asegurar que usa el último valor escrito
        $this->validate([
            'addressDetails' => 'required|string|min:5|max:300',
            'customerName' => 'required|string|min:3|max:100',
            'customerPhone' => ['required', 'regex:/^[0-9]{10,11}$/'],
        ], [
            'customerPhone.regex' => 'El teléfono debe contener solo números (10 u 11 dígitos, ej. 04248661573).',
        ]);

        $this->createdRequest = $quoteService->createRequest([
            'service_category_id' => $this->selectedCategoryId,
            'service_item_id' => $this->selectedItemId,
            'custom_service_text' => $this->isCustomService ? $this->customServiceText : null,
            'selected_issue_ids' => $this->selectedIssueIds,
            'custom_issue_description' => $this->customIssueDescription,
            'service_zone_id' => $this->selectedZoneId,
            'address_details' => $this->addressDetails,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'customer_name' => trim($this->customerName),
            'customer_phone' => trim($this->customerPhone),
        ]);

        // Limpia la caché computada de whatsappUrl para que tome los datos recién guardados
        unset($this->whatsappUrl);
    }

    public function restartWizard(): void
    {
        $this->reset([
            'step', 'selectedCategoryId', 'selectedItemId', 'isCustomService',
            'customServiceText', 'selectedIssueIds', 'customIssueDescription',
            'selectedZoneId', 'addressDetails', 'latitude', 'longitude', 'createdRequest',
            'customerName', 'customerPhone',
        ]);

        if (auth()->check()) {
            $this->customerName = auth()->user()->name ?? '';
            $this->customerPhone = auth()->user()->phone ?? '';
        }

        $this->step = 1;
    }

    // ==================== PROPIEDADES COMPUTADAS ====================
    #[Computed]
    public function progressPercent(): int
    {
        return $this->step * 25;
    }

    #[Computed]
    public function stepTitle(): string
    {
        return match ($this->step) {
            1 => 'Selecciona tu equipo o servicio',
            2 => 'Especifica la falla o trabajo',
            3 => 'Ubicación y datos de contacto',
            4 => 'Resumen y presupuesto estimado',
            default => '',
        };
    }

    #[Computed]
    public function categories()
    {
        return ServiceCategory::where('is_active', true)->orderBy('sort_order')->get();
    }

    #[Computed]
    public function availableItems()
    {
        return ServiceItem::with('category')
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->when($this->selectedCategoryId, fn ($q) => $q->where('service_category_id', $this->selectedCategoryId))
            ->orderBy('sort_order')
            ->get();
    }

    #[Computed]
    public function selectedItem(): ?ServiceItem
    {
        return $this->selectedItemId ? ServiceItem::with('category')->find($this->selectedItemId) : null;
    }

    #[Computed]
    public function availableIssues()
    {
        if (! $this->selectedItemId) {
            return collect();
        }

        return ServiceIssue::where('service_item_id', $this->selectedItemId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    #[Computed]
    public function zones()
    {
        return ServiceZone::where('is_active', true)->orderBy('city')->orderBy('zone_name')->get();
    }

    #[Computed]
    public function estimate(): array
    {
        return app(DiagnosticQuoteService::class)->calculateEstimate(
            $this->selectedItemId,
            $this->selectedIssueIds,
            $this->selectedZoneId
        );
    }

    #[Computed]
    public function whatsappUrl(): string
    {
        if (! $this->createdRequest) {
            return '#';
        }

        $phone = preg_replace('/\D/', '', SystemSetting::getValue('whatsapp_number', '584140000000'));
        $serviceName = $this->createdRequest->item?->name ?? $this->createdRequest->custom_service_text;
        $zoneName = $this->createdRequest->zone?->zone_name ?? 'Sin sector';

        $msg = "Hola *General Service Morales*, acabo de generar la solicitud *{$this->createdRequest->code}*:\n"
             . "• *Cliente:* {$this->createdRequest->customer_name}\n"
             . "• *Servicio:* {$serviceName}\n"
             . "• *Ubicación:* {$zoneName} - {$this->createdRequest->address_details}\n"
             . "• *Estimado:* \${$this->createdRequest->estimated_min_usd} - \${$this->createdRequest->estimated_max_usd} USD";

        return "https://wa.me/{$phone}?text=" . urlencode($msg);
    }
};
?>

<div class="max-w-5xl mx-auto space-y-6">

    {{-- BARRA DE PROGRESO (Paso X de 4) --}}
    <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/90 shadow-xs space-y-3">
        <div class="flex items-center justify-between text-xs sm:text-sm font-bold">
            <span class="text-brand-primary">
                Paso {{ $step }} de 4 • {{ $this->stepTitle }}
            </span>
            <span class="text-slate-500">{{ $this->progressPercent }}%</span>
        </div>
        <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
            <div class="h-full bg-brand-primary rounded-full transition-all duration-300"
                 style="width: {{ $this->progressPercent }}%"></div>
        </div>
    </div>

    {{-- ==================== PASO 1: SELECCIÓN DE EQUIPO O SERVICIO ==================== --}}
    @if ($step === 1)
        <div class="space-y-6">
            <div>
                <span class="inline-block px-3 py-1 rounded-lg bg-sky-100 text-brand-primary text-xs font-bold">
                    Asesor Técnico Digital
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-3 tracking-tight">
                    ¿Con qué equipo o instalación necesitas ayuda hoy?
                </h2>
                <p class="text-sm sm:text-base text-slate-500 mt-1">
                    Selecciona una categoría o equipo para diagnosticar la falla y calcular un presupuesto estimado en USD y Bolívares (BCV).
                </p>
            </div>

            {{-- Filtro rápido por Rubro (Administrado desde Admin) --}}
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="filterByCategory(null)"
                        class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold border transition cursor-pointer
                        {{ is_null($selectedCategoryId) ? 'bg-brand-dark text-white border-brand-dark' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">
                    Todos los servicios
                </button>
                @foreach ($this->categories as $category)
                    <button type="button" wire:click="filterByCategory({{ $category->id }})"
                            class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold border transition cursor-pointer
                            {{ $selectedCategoryId === $category->id ? 'bg-brand-dark text-white border-brand-dark' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>

            {{-- Cuadrícula de Equipos / Servicios --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($this->availableItems as $item)
                    <button type="button" wire:click="selectServiceItem({{ $item->id }})"
                            class="group text-left bg-white p-5 rounded-2xl border-2 border-slate-200/80 hover:border-brand-primary hover:shadow-md transition flex items-start gap-4 cursor-pointer">
                        <div class="w-12 h-12 rounded-xl bg-sky-50 text-brand-primary group-hover:bg-brand-primary group-hover:text-white flex items-center justify-center shrink-0 transition">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z" />
                            </svg>
                        </div>
                        <div class="space-y-1.5 flex-1">
                            <span class="inline-block px-2.5 py-0.5 rounded-md bg-sky-100/80 text-brand-primary text-[11px] font-extrabold tracking-wide uppercase">
                                {{ $item->badge_label ?: $item->category?->name }}
                            </span>
                            <h3 class="text-lg font-extrabold text-slate-900 group-hover:text-brand-primary transition">
                                {{ $item->name }}
                            </h3>
                            @if ($item->description)
                                <p class="text-xs text-slate-500">{{ $item->description }}</p>
                            @endif
                            <p class="text-xs font-semibold text-slate-400 pt-1">
                                Revisión técnica desde ${{ number_format($item->base_fee_usd, 2) }} USD
                            </p>
                        </div>
                    </button>
                @endforeach

                {{-- Tarjeta Opcional: Especificar otro servicio --}}
                <div class="md:col-span-2 bg-white p-5 rounded-2xl border-2 border-dashed {{ $isCustomService ? 'border-brand-primary bg-sky-50/30' : 'border-slate-300' }}">
                    @if (! $isCustomService)
                        <button type="button" wire:click="enableCustomService"
                                class="w-full flex items-center justify-between text-left cursor-pointer">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                </div>
                                <div>
                                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[11px] font-extrabold uppercase">
                                        Servicio Personalizado
                                    </span>
                                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900 mt-1">
                                        ¿No ves tu equipo o necesitas otro servicio?
                                    </h3>
                                    <p class="text-xs text-slate-500">Especifícalo manualmente y un técnico evaluará tu caso.</p>
                                </div>
                            </div>
                            <span class="text-sm font-bold text-brand-primary hidden sm:inline">Especificar →</span>
                        </button>
                    @else
                        <div class="space-y-3">
                            <label class="block text-sm font-bold text-slate-900">
                                ¿Qué equipo o servicio necesitas atender? *
                            </label>
                            <div class="flex flex-col sm:flex-row gap-3">
                                <input type="text" wire:model="customServiceText"
                                       placeholder="Ej. Nevera Samsung dos puertas, cableado de local, mantenimiento de cava..."
                                       class="flex-1 rounded-xl border-slate-300 text-sm focus:border-brand-primary focus:ring-brand-primary">
                                <button type="button" wire:click="confirmCustomServiceAndNext"
                                        class="px-5 py-2.5 rounded-xl bg-brand-primary text-white text-sm font-bold hover:bg-sky-600 transition cursor-pointer">
                                    Continuar →
                                </button>
                            </div>
                            @error('customServiceText')
                                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== PASO 2: FALLA O REQUERIMIENTO ==================== --}}
    @if ($step === 2)
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-xs space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">
                        {{ $this->selectedItem?->name ?? $customServiceText }}
                    </span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1">
                        ¿Qué falla presenta o qué trabajo deseas realizar?
                    </h2>
                </div>
                <button type="button" wire:click="$set('step', 1)"
                        class="text-xs font-bold text-slate-500 hover:text-slate-800 px-3 py-1.5 rounded-lg bg-slate-100 cursor-pointer">
                    ← Cambiar equipo
                </button>
            </div>

            {{-- Fallas configuradas en Admin para el equipo elegido --}}
            @if ($this->availableIssues->isNotEmpty())
                <div class="space-y-2.5">
                    <p class="text-xs font-bold text-slate-500 uppercase">Selecciona una o varias opciones:</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($this->availableIssues as $issue)
                            @php $checked = in_array($issue->id, $selectedIssueIds); @endphp
                            <button type="button" wire:click="toggleIssue({{ $issue->id }})"
                                    class="text-left p-4 rounded-xl border-2 transition flex items-start justify-between gap-3 cursor-pointer
                                    {{ $checked ? 'border-brand-primary bg-sky-50/60' : 'border-slate-200 hover:border-slate-300' }}">
                                <div class="space-y-1">
                                    <div class="font-bold text-sm text-slate-900">{{ $issue->name }}</div>
                                    @if ($issue->hint)
                                        <p class="text-xs text-slate-500">{{ $issue->hint }}</p>
                                    @endif
                                    <div class="text-xs font-bold text-brand-primary pt-1">
                                        Est. ${{ number_format($issue->estimated_min_usd, 0) }} – ${{ number_format($issue->estimated_max_usd, 0) }} USD
                                    </div>
                                </div>
                                <div class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 mt-0.5
                                    {{ $checked ? 'bg-brand-primary border-brand-primary text-white' : 'border-slate-300 bg-white' }}">
                                    @if ($checked)
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Detalle adicional / Descripción libre de la falla --}}
            <div class="space-y-2">
                <label class="block text-sm font-bold text-slate-800">
                    {{ $this->availableIssues->isNotEmpty() ? 'Detalles adicionales de la falla (Opcional)' : 'Describe la falla o trabajo que necesitas *' }}
                </label>
                <textarea wire:model="customIssueDescription" rows="3"
                          placeholder="Ej. El equipo enciende pero a los 10 minutos se apaga el compresor, marca error E4 en pantalla..."
                          class="w-full rounded-xl border-slate-300 text-sm focus:border-brand-primary focus:ring-brand-primary"></textarea>
                @error('customIssueDescription')
                    <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
                @error('issue_selection')
                    <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                <button type="button" wire:click="$set('step', 1)"
                        class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Anterior
                </button>
                <button type="button"
                        wire:click="goToStep3"
                        wire:loading.attr="disabled"
                        wire:target="goToStep3"
                        class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-brand-primary text-white text-sm font-bold hover:bg-sky-600 disabled:opacity-60 disabled:cursor-not-allowed shadow-sm transition cursor-pointer">
                    <svg wire:loading wire:target="goToStep3" class="w-4 h-4 animate-spin text-white shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="goToStep3">Continuar a Ubicación</span>
                    <span wire:loading wire:target="goToStep3">Cargando...</span>
                </button>
            </div>
        </div>
    @endif

    {{-- ==================== PASO 3: UBICACIÓN Y CONTACTO ==================== --}}
    @if ($step === 3)
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-xs space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Cobertura y Atención</span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1">
                    ¿Dónde realizaremos el servicio?
                </h2>
                <p class="text-xs sm:text-sm text-slate-500">Indica tu sector y dirección para asignar el técnico más cercano.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Sector / Zona de Ubicación</label>
                    <select wire:model.live="selectedZoneId" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">Selecciona un sector...</option>
                        @foreach ($this->zones as $zone)
                            <option value="{{ $zone->id }}">
                                {{ $zone->city }} - {{ $zone->zone_name }}
                                {{ $zone->surcharge_usd > 0 ? '(+$' . number_format($zone->surcharge_usd, 2) . ' traslado)' : '(Sin recargo)' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <button type="button"
                            x-data
                            x-on:click="
                                if (navigator.geolocation) {
                                    navigator.geolocation.getCurrentPosition(pos => {
                                        $wire.setGpsCoordinates(pos.coords.latitude, pos.coords.longitude);
                                    });
                                }
                            "
                            class="w-full py-2.5 px-4 rounded-xl border border-sky-200 bg-sky-50 text-brand-primary text-xs sm:text-sm font-bold hover:bg-sky-100 transition flex items-center justify-center gap-2 cursor-pointer">
                        <span>{{ $latitude ? 'Ubicación GPS Capturada ✓' : 'Adjuntar mi ubicación GPS actual (Opcional)' }}</span>
                    </button>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Dirección Exacta y Punto de Referencia *</label>
                    <input type="text" wire:model="addressDetails"
                           placeholder="Ej. Calle Bolívar, casa #14, frente a la panadería..."
                           class="w-full rounded-xl border-slate-300 text-sm">
                    @error('addressDetails') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tu Nombre y Apellido *</label>
                    <input type="text" wire:model.blur="customerName" placeholder="Ej. Carlos Pérez"
                        class="w-full rounded-xl border-slate-300 text-sm">
                    @error('customerName') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Teléfono / WhatsApp *</label>
                    <input type="tel" input-mode="numeric" max-length="11" wire:model.blur="customerPhone" x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 11)" placeholder="Ej. 0414-1234567"
                        class="w-full rounded-lg border-slate-300 text-sm">
                    @error('customerPhone') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                <button type="button" wire:click="$set('step', 2)"
                        class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Anterior
                </button>
                <button type="button"
                        wire:click="goToStep4"
                        wire:loading.attr="disabled"
                        wire:target="goToStep4"
                        class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg bg-brand-primary text-white text-sm font-bold hover:bg-sky-600 disabled:opacity-60 disabled:cursor-not-allowed shadow-sm transition cursor-pointer">
                    <svg wire:loading wire:target="goToStep4" class="w-4 h-4 animate-spin text-white shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="goToStep4">Ver presupuesto estimado</span>
                    <span wire:loading wire:target="goToStep4">Calculando...</span>
                </button>
            </div>
        </div>
    @endif

    {{-- ==================== PASO 4: RESUMEN Y PRESUPUESTO BCV ==================== --}}
    @if ($step === 4)
        @php $est = $this->estimate; @endphp

        @if (! $createdRequest)
            <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-xs space-y-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Diagnóstico Preliminar</span>
                    <h2 class="text-lg sm:text-2xl font-extrabold text-slate-900 mt-1">
                        Resumen de tu solicitud y presupuesto estimado
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Detalles seleccionados --}}
                    <div class="space-y-3 bg-slate-50 p-5 rounded-2xl border border-slate-200/80 text-sm">
                        <div>
                            <span class="text-xs text-slate-500 block">Servicio / Equipo:</span>
                            <strong class="text-slate-900 text-base">{{ $this->selectedItem?->name ?? $customServiceText }}</strong>
                        </div>

                        @if (! empty($selectedIssueIds))
                            <div>
                                <span class="text-xs text-slate-500 block">Fallas reportadas:</span>
                                <ul class="list-disc list-inside font-medium text-slate-800 mt-1">
                                    @foreach ($this->availableIssues->whereIn('id', $selectedIssueIds) as $iss)
                                        <li>{{ $iss->name }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($customIssueDescription)
                            <div>
                                <span class="text-xs text-slate-500 block">Observaciones:</span>
                                <p class="text-slate-700">{{ $customIssueDescription }}</p>
                            </div>
                        @endif

                        <div class="pt-2 border-t border-slate-200">
                            <span class="text-xs text-slate-500 block">Ubicación y Contacto:</span>
                            <p class="font-semibold text-slate-800">{{ $addressDetails }}</p>
                            <p class="text-xs text-slate-600">{{ $customerName }} • {{ $customerPhone }}</p>
                        </div>
                    </div>

                    {{-- Tarjeta de Presupuesto USD y Bolívares BCV --}}
                    <div class="bg-brand-dark text-white p-6 rounded-2lg flex flex-col justify-between space-y-4">
                        <div>
                            <span class="inline-block px-3 py-1 rounded-full bg-sky-500/20 text-sky-300 text-xs font-bold">
                                Tasa BCV aplicada: Bs. {{ number_format($est['rate'], 2, ',', '.') }}
                            </span>

                            <h3 class="text-sm text-slate-300 mt-4">Inversión Estimada del Servicio:</h3>
                            <div class="text-3lg sm:text-4lg font-extrabold text-white mt-1">
                                @if ($est['min_usd'] == $est['max_usd'])
                                    ${{ number_format($est['min_usd'], 2) }} <span class="text-base font-normal text-slate-400">USD</span>
                                @else
                                    ${{ number_format($est['min_usd'], 2) }} – ${{ number_format($est['max_usd'], 2) }} <span class="text-base font-normal text-slate-400">USD</span>
                                @endif
                            </div>

                            <div class="text-sm sm:text-base font-bold text-amber-300 mt-2">
                                ≈ Bs. {{ number_format($est['min_bs'], 2, ',', '.') }}
                                @if ($est['min_bs'] != $est['max_bs'])
                                    – Bs. {{ number_format($est['max_bs'], 2, ',', '.') }}
                                @endif
                            </div>
                        </div>

                        <p class="text-xs text-slate-400 leading-relaxed">
                            * Este monto es referencial según los síntomas seleccionados y se confirma en la revisión técnica presencial.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                    <button type="button" wire:click="$set('step', 3)"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Anterior
                    </button>
                    <button type="button"
                            wire:click="submitDiagnostic"
                            wire:loading.attr="disabled"
                            wire:target="submitDiagnostic"
                            class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-xl bg-brand-primary text-white text-sm font-extrabold hover:bg-sky-500 disabled:opacity-60 disabled:cursor-not-allowed shadow-md transition cursor-pointer">
                        <svg wire:loading wire:target="submitDiagnostic" class="w-4 h-4 animate-spin text-white shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="submitDiagnostic">Confirmar</span>
                        <span wire:loading wire:target="submitDiagnostic">Enviando solicitud...</span>
                    </button>
                </div>
            </div>
        @else
            {{-- PANTALLA DE CONFIRMACIÓN EXITOSA --}}
            <div class="bg-white p-8 rounded-2xl border border-emerald-200 shadow-sm text-center max-w-2xl mx-auto space-y-5">
                <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
                    <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>

                <div>
                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-extrabold">
                        Solicitud Registrada • Código {{ $createdRequest->code }}
                    </span>
                    <h2 class="text-2xl font-extrabold text-slate-900 mt-3">
                        ¡Hemos recibido tu diagnóstico!
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">
                        Nuestro equipo técnico en Pariaguán revisará tu solicitud y se comunicará contigo al <strong>{{ $createdRequest->customer_phone }}</strong>.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <a href="{{ $this->whatsappUrl }}" target="_blank"
                       class="w-full sm:w-auto px-6 py-3 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 transition">
                        Enviar resumen por whatsApp
                    </a>
                    <button type="button" wire:click="restartWizard"
                            class="w-full sm:w-auto px-6 py-3 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Realizar otro diagnóstico
                    </button>
                </div>
            </div>
        @endif
    @endif
</div>