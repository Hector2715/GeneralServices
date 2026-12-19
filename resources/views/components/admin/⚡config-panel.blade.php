<?php

use App\Enums\DiagnosticStatus;
use App\Enums\UserRole;
use App\Models\DiagnosticRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ServiceCategory;
use App\Models\ServiceIssue;
use App\Models\ServiceItem;
use App\Models\ServiceZone;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Currency\BcvRateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public string $activeTab = 'requests'; // requests, categories, issues, zones, settings, technicians, products, orders

    // --- Tab: Ajustes Generales y Tasa BCV ---
    public float $bcvRate = 930.00;
    public string $businessName = '';
    public string $businessCity = '';
    public string $businessTagline = '';
    public string $businessSchedule = '';
    public string $whatsappNumber = '';

    // --- Tab: Rubros (Categorías) ---
    public ?int $editingCategoryId = null;
    public string $categoryName = '';
    public string $categoryBadge = '';
    public string $categoryDescription = '';
    public bool $categoryActive = true;

    // --- Tab: Equipos / Sub-servicios ---
    public ?int $selectedCategoryIdForItem = null;
    public ?int $editingItemId = null;
    public string $itemName = '';
    public string $itemBadge = '';
    public float $itemBaseFee = 10.00;
    public bool $itemActive = true;

    // --- Tab: Fallas y Tarifas ---
    public ?int $selectedItemIdForIssue = null;
    public ?int $editingIssueId = null;
    public string $issueName = '';
    public string $issueHint = '';
    public float $issueMinUsd = 15.00;
    public float $issueMaxUsd = 35.00;
    public bool $issueActive = true;

    // --- Tab: Zonas / Ubicaciones ---
    public ?int $editingZoneId = null;
    public string $zoneCity = 'Pariaguán';
    public string $zoneName = '';
    public float $zoneSurcharge = 0.00;
    public bool $zoneActive = true;

    // --- Tab: Equipo Técnico ---
    public string $techName = '';
    public string $techEmail = '';
    public string $techPhone = '';
    public string $techSpecialty = '';
    public string $techPassword = '';

    // --- Tab: Catálogo / Repuestos ---
    public ?int $editingProductId = null;
    public ?int $productCategoryId = null;
    public string $productSku = '';
    public string $productName = '';
    public string $productBrand = '';
    public string $productDescription = '';
    public float $productPriceUsd = 0.00;
    public int $productStock = 1;
    public bool $productActive = true;

    // --- Modal de Confirmación de Eliminación ---
    public bool $confirmDeleteModal = false;
    public string $deleteType = ''; // category, item, issue, zone, product
    public ?int $deleteTargetId = null;
    public string $deleteTargetLabel = '';

    public function mount(BcvRateService $rateService): void
    {
        $this->bcvRate = $rateService->getCurrentRate();
        $this->businessName = SystemSetting::getValue('business_name', 'General Service Morales');
        $this->businessCity = SystemSetting::getValue('business_city', 'Pariaguán');
        $this->businessTagline = SystemSetting::getValue('business_tagline', '');
        $this->businessSchedule = SystemSetting::getValue('business_schedule', '');
        $this->whatsappNumber = SystemSetting::getValue('whatsapp_number', '');

        $this->selectedCategoryIdForItem = ServiceCategory::orderBy('sort_order')->value('id');
        $this->selectedItemIdForIssue = ServiceItem::orderBy('sort_order')->value('id');
    }

    // ==================== GUARDAR AJUSTES Y TASA BCV ====================
    public function saveGeneralSettings(BcvRateService $rateService): void
    {
        $this->validate([
            'bcvRate' => 'required|numeric|min:0.01',
            'businessName' => 'required|string|max:120',
            'businessCity' => 'required|string|max:80',
        ]);

        $rateService->updateRate($this->bcvRate, 'Manual Admin');

        SystemSetting::setValue('business_name', $this->businessName, 'general');
        SystemSetting::setValue('business_city', $this->businessCity, 'general');
        SystemSetting::setValue('business_tagline', $this->businessTagline, 'general');
        SystemSetting::setValue('business_schedule', $this->businessSchedule, 'schedule');
        SystemSetting::setValue('whatsapp_number', $this->whatsappNumber, 'contact');

        $this->dispatch('bcv-rate-updated');
        $this->dispatch('settings-updated');
        session()->flash('admin_message', 'Configuración general y Tasa BCV actualizadas correctamente.');
    }

    // ==================== CRUD RUBROS (CATEGORÍAS) ====================
    public function saveCategory(): void
    {
        $this->validate([
            'categoryName' => 'required|string|max:100',
            'categoryBadge' => 'nullable|string|max:60',
        ]);

        ServiceCategory::updateOrCreate(
            ['id' => $this->editingCategoryId],
            [
                'name' => $this->categoryName,
                'badge_label' => strtoupper($this->categoryBadge ?: $this->categoryName),
                'description' => $this->categoryDescription,
                'is_active' => $this->categoryActive,
            ]
        );

        $this->resetCategoryForm();
        session()->flash('admin_message', 'Rubro de servicio guardado.');
    }

    public function editCategory(int $id): void
    {
        $cat = ServiceCategory::findOrFail($id);
        $this->editingCategoryId = $cat->id;
        $this->categoryName = $cat->name;
        $this->categoryBadge = $cat->badge_label ?? '';
        $this->categoryDescription = $cat->description ?? '';
        $this->categoryActive = $cat->is_active;
    }

    public function resetCategoryForm(): void
    {
        $this->reset(['editingCategoryId', 'categoryName', 'categoryBadge', 'categoryDescription']);
        $this->categoryActive = true;
    }

    // ===================== TECNICOS / REPORTES =====================
    public function createTechnician(): void
    {
        $this->validate([
            'techName' => 'required|string|min:3|max:100',
            'techEmail' => 'required|email|unique:users,email',
            'techPhone' => 'required|string|min:7|max:25',
            'techSpecialty' => 'required|string|max:100',
            'techPassword' => 'required|string|min:6',
        ]);

        User::create([
            'name' => $this->techName,
            'email' => $this->techEmail,
            'phone' => $this->techPhone,
            'specialty' => $this->techSpecialty,
            'password' => Hash::make($this->techPassword),
            'role' => UserRole::Technician,
            'is_active' => true,
        ]);

        $this->reset(['techName', 'techEmail', 'techPhone', 'techSpecialty', 'techPassword']);
        session()->flash('admin_message', 'Técnico registrado correctamente.');
    }

    public function assignTechnician(int $requestId, $technicianId): void
    {
        $req = DiagnosticRequest::findOrFail($requestId);
        $techId = $technicianId ? (int) $technicianId : null;

        $req->update([
            'technician_id' => $techId,
            'status' => $techId ? DiagnosticStatus::Assigned : DiagnosticStatus::Pending,
        ]);

        session()->flash('admin_message', "Técnico asignado a la orden {$req->code}.");
    }

    // ==================== CRUD EQUIPOS / SUB-SERVICIOS ====================
    public function saveItem(): void
    {
        $this->validate([
            'selectedCategoryIdForItem' => 'required|exists:service_categories,id',
            'itemName' => 'required|string|max:120',
            'itemBaseFee' => 'required|numeric|min:0',
        ]);

        ServiceItem::updateOrCreate(
            ['id' => $this->editingItemId],
            [
                'service_category_id' => $this->selectedCategoryIdForItem,
                'name' => $this->itemName,
                'badge_label' => strtoupper($this->itemBadge ?: 'SERVICIO TÉCNICO'),
                'base_fee_usd' => $this->itemBaseFee,
                'is_active' => $this->itemActive,
            ]
        );

        $this->resetItemForm();
        session()->flash('admin_message', 'Equipo / Sub-servicio guardado.');
    }

    public function editItem(int $id): void
    {
        $item = ServiceItem::findOrFail($id);
        $this->editingItemId = $item->id;
        $this->selectedCategoryIdForItem = $item->service_category_id;
        $this->itemName = $item->name;
        $this->itemBadge = $item->badge_label ?? '';
        $this->itemBaseFee = (float) $item->base_fee_usd;
        $this->itemActive = $item->is_active;
    }

    public function resetItemForm(): void
    {
        $this->reset(['editingItemId', 'itemName', 'itemBadge']);
        $this->itemBaseFee = 10.00;
        $this->itemActive = true;
    }

    // ==================== CRUD FALLAS Y TARIFAS ====================
    public function saveIssue(): void
    {
        $this->validate([
            'selectedItemIdForIssue' => 'required|exists:service_items,id',
            'issueName' => 'required|string|max:150',
            'issueMinUsd' => 'required|numeric|min:0',
            'issueMaxUsd' => 'required|numeric|gte:issueMinUsd',
        ]);

        ServiceIssue::updateOrCreate(
            ['id' => $this->editingIssueId],
            [
                'service_item_id' => $this->selectedItemIdForIssue,
                'name' => $this->issueName,
                'hint' => $this->issueHint,
                'estimated_min_usd' => $this->issueMinUsd,
                'estimated_max_usd' => $this->issueMaxUsd,
                'is_active' => $this->issueActive,
            ]
        );

        $this->resetIssueForm();
        session()->flash('admin_message', 'Falla y tarifa guardadas correctamente.');
    }

    public function editIssue(int $id): void
    {
        $issue = ServiceIssue::findOrFail($id);
        $this->editingIssueId = $issue->id;
        $this->selectedItemIdForIssue = $issue->service_item_id;
        $this->issueName = $issue->name;
        $this->issueHint = $issue->hint ?? '';
        $this->issueMinUsd = (float) $issue->estimated_min_usd;
        $this->issueMaxUsd = (float) $issue->estimated_max_usd;
        $this->issueActive = $issue->is_active;
    }

    public function resetIssueForm(): void
    {
        $this->reset(['editingIssueId', 'issueName', 'issueHint']);
        $this->issueMinUsd = 15.00;
        $this->issueMaxUsd = 35.00;
        $this->issueActive = true;
    }

    // ==================== CRUD ZONAS DE UBICACIÓN ====================
    public function saveZone(): void
    {
        $this->validate([
            'zoneCity' => 'required|string|max:80',
            'zoneName' => 'required|string|max:120',
            'zoneSurcharge' => 'required|numeric|min:0',
        ]);

        ServiceZone::updateOrCreate(
            ['id' => $this->editingZoneId],
            [
                'city' => $this->zoneCity,
                'zone_name' => $this->zoneName,
                'surcharge_usd' => $this->zoneSurcharge,
                'is_active' => $this->zoneActive,
            ]
        );

        $this->resetZoneForm();
        session()->flash('admin_message', 'Zona de ubicación guardada.');
    }

    public function editZone(int $id): void
    {
        $zone = ServiceZone::findOrFail($id);
        $this->editingZoneId = $zone->id;
        $this->zoneCity = $zone->city;
        $this->zoneName = $zone->zone_name;
        $this->zoneSurcharge = (float) $zone->surcharge_usd;
        $this->zoneActive = $zone->is_active;
    }

    public function resetZoneForm(): void
    {
        $this->reset(['editingZoneId', 'zoneName']);
        $this->zoneCity = 'Pariaguán';
        $this->zoneSurcharge = 0.00;
        $this->zoneActive = true;
    }

    // ==================== GESTIÓN DE SOLICITUDES ====================
    public function updateRequestStatus(int $requestId, string $newStatus): void
    {
        $req = DiagnosticRequest::findOrFail($requestId);
        $req->update(['status' => DiagnosticStatus::from($newStatus)]);
        session()->flash('admin_message', "Estado de solicitud {$req->code} actualizado.");
    }

    // ==================== CRUD CATÁLOGO / REPUESTOS ====================
    public function saveProduct(): void
    {
        $this->validate([
            'productCategoryId' => 'nullable|exists:service_categories,id',
            'productSku' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->ignore($this->editingProductId),
            ],
            'productName' => 'required|string|max:150',
            'productBrand' => 'nullable|string|max:80',
            'productDescription' => 'nullable|string|max:500',
            'productPriceUsd' => 'required|numeric|min:0',
            'productStock' => 'required|integer|min:0',
        ], [
            'productName.required' => 'El nombre del repuesto o producto es obligatorio.',
            'productSku.unique' => 'Ese código SKU ya está registrado en otro producto.',
        ]);

        Product::updateOrCreate(
            ['id' => $this->editingProductId],
            [
                'service_category_id' => $this->productCategoryId ?: null,
                'sku' => $this->productSku !== '' ? strtoupper(trim($this->productSku)) : null,
                'name' => trim($this->productName),
                'brand' => trim($this->productBrand) ?: null,
                'description' => trim($this->productDescription) ?: null,
                'price_usd' => $this->productPriceUsd,
                'stock' => $this->productStock,
                'is_active' => $this->productActive,
            ]
        );

        $this->resetProductForm();
        session()->flash('admin_message', 'Producto guardado en el catálogo correctamente.');
    }

    public function updateOrderStatus(int $orderId, string $newStatus): void
    {
        DB::transaction(function () use ($orderId, $newStatus) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($orderId);

            // Si pasa a 'confirmed' o 'delivered' y aún no se había descontado el stock -> DESCONTAR
            if (in_array($newStatus, ['confirmed', 'delivered'], true) && ! $order->stock_deducted) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)
                            ->where('stock', '>=', $item->quantity)
                            ->decrement('stock', $item->quantity);
                    }
                }
                $order->stock_deducted = true;
            }

            // Si pasa a 'cancelled' y el stock ya había sido descontado -> DEVOLVER AL INVENTARIO
            if ($newStatus === 'cancelled' && $order->stock_deducted) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)
                            ->increment('stock', $item->quantity);
                    }
                }
                $order->stock_deducted = false;
            }

            $order->status = $newStatus;
            $order->save();
        });

        session()->flash('admin_message', 'Estado del pedido actualizado e inventario sincronizado.');
    }

    public function editProduct(int $id): void
    {
        $prod = Product::findOrFail($id);
        $this->editingProductId = $prod->id;
        $this->productCategoryId = $prod->service_category_id;
        $this->productSku = $prod->sku ?? '';
        $this->productName = $prod->name;
        $this->productBrand = $prod->brand ?? '';
        $this->productDescription = $prod->description ?? '';
        $this->productPriceUsd = (float) $prod->price_usd;
        $this->productStock = (int) $prod->stock;
        $this->productActive = $prod->is_active;
    }

    public function resetProductForm(): void
    {
        $this->reset([
            'editingProductId', 'productCategoryId', 'productSku',
            'productName', 'productBrand', 'productDescription',
        ]);
        $this->productPriceUsd = 0.00;
        $this->productStock = 1;
        $this->productActive = true;
    }

    // ==================== MODAL CONFIRMACIÓN ELIMINAR ====================
    public function confirmDelete(string $type, int $id, string $label): void
    {
        $this->deleteType = $type;
        $this->deleteTargetId = $id;
        $this->deleteTargetLabel = $label;
        $this->confirmDeleteModal = true;
    }

    public function executeDelete(): void
    {
        match ($this->deleteType) {
            'category' => ServiceCategory::where('id', $this->deleteTargetId)->delete(),
            'item' => ServiceItem::where('id', $this->deleteTargetId)->delete(),
            'issue' => ServiceIssue::where('id', $this->deleteTargetId)->delete(),
            'zone' => ServiceZone::where('id', $this->deleteTargetId)->delete(),
            'product' => Product::where('id', $this->deleteTargetId)->delete(),
            default => null,
        };

        $this->confirmDeleteModal = false;
        $this->reset(['deleteType', 'deleteTargetId', 'deleteTargetLabel']);
        session()->flash('admin_message', 'Registro eliminado correctamente.');
    }

    public function with(): array
    {
        return [
            'categories' => ServiceCategory::withCount('items')->orderBy('sort_order')->get(),
            'items' => ServiceItem::with('category')
                ->when($this->selectedCategoryIdForItem, fn ($q) => $q->where('service_category_id', $this->selectedCategoryIdForItem))
                ->orderBy('sort_order')
                ->get(),
            'allItems' => ServiceItem::with('category')->orderBy('name')->get(),
            'issues' => ServiceIssue::when($this->selectedItemIdForIssue, fn ($q) => $q->where('service_item_id', $this->selectedItemIdForIssue))
                ->orderBy('sort_order')
                ->get(),
            'zones' => ServiceZone::orderBy('city')->orderBy('zone_name')->get(),
            'requests' => DiagnosticRequest::with(['category', 'item', 'zone', 'technician'])->latest()->take(30)->get(),
            'technicians' => User::where('role', UserRole::Technician)->orderBy('name')->get(),
            'products' => Product::with('category')->latest()->get(),
            'orders' => Order::with('items.product')->latest()->take(30)->get(),
        ];
    }
};
?>

<div class="space-y-6 min-w-0 max-w-full">
    {{-- Encabezado del Panel Admin --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm min-w-0">
        <div class="min-w-0">
            <span class="inline-block px-3 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800">
                Panel de Control • General Service Morales
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-2 break-words">Administración de Servicios y Tarifas</h2>
            <p class="text-xs sm:text-sm text-slate-500">Todo lo que configures aquí alimenta en tiempo real el cotizador de clientes.</p>
        </div>
    </div>

    @if (session('admin_message'))
        <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between gap-3">
            <span class="break-words">{{ session('admin_message') }}</span>
        </div>
    @endif

    {{-- Navegación Interna de Admin --}}
    <div class="flex gap-1.5 sm:gap-2 overflow-x-auto pb-1 sm:flex-wrap bg-white p-2 rounded-2xl border border-slate-200 shadow-sm">
        @php
            $tabs = [
                'requests' => 'Solicitudes Recibidas',
                'categories' => 'Rubros y Equipos',
                'issues' => 'Fallas y Precios',
                'zones' => 'Ubicaciones / Zonas',
                'settings' => ' Tasa BCV y Horarios',
                'technicians' => 'Equipo Técnico',
                'products' => 'Catálogo de Repuestos',
                'orders' => 'Pedidos Tienda',
            ];
        @endphp

        @foreach ($tabs as $key => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                    class="px-3 sm:px-4 py-2 sm:py-2.5 rounded-lg text-xs sm:text-sm font-semibold whitespace-nowrap shrink-0 transition cursor-pointer
                    {{ $activeTab === $key ? 'bg-brand-primary text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- ==================== TAB 1: SOLICITUDES RECIBIDAS ==================== --}}
    @if ($activeTab === 'requests')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden min-w-0">
            <div class="p-4 sm:p-6 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-900">Diagnósticos Solicitados por Clientes</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Código</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Cliente</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Servicio / Equipo</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Ubicación</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Estimado (USD / Bs)</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Técnico Asignado</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($requests as $req)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 sm:px-5 py-4 font-bold text-brand-primary whitespace-nowrap">{{ $req->code }}</td>
                                <td class="px-4 sm:px-5 py-4">
                                    <div class="font-semibold text-slate-900">{{ $req->customer_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $req->customer_phone }}</div>
                                </td>
                                <td class="px-4 sm:px-5 py-4">
                                    <div class="font-medium text-slate-800">
                                        {{ $req->item?->name ?? $req->custom_service_text ?? 'Servicio Personalizado' }}
                                    </div>
                                    @if ($req->custom_issue_description)
                                        <div class="text-xs text-slate-500 line-clamp-1">{{ $req->custom_issue_description }}</div>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-5 py-4">
                                    <div class="font-medium text-slate-800">{{ $req->zone?->zone_name ?? 'Sin zona' }}</div>
                                    <div class="text-xs text-slate-500">{{ $req->address_details }}</div>
                                </td>
                                <td class="px-4 sm:px-5 py-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-900">
                                        ${{ number_format($req->estimated_min_usd, 2) }} - ${{ number_format($req->estimated_max_usd, 2) }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        Bs. {{ number_format($req->estimated_min_usd * $req->exchange_rate_snapshot, 2, ',', '.') }}
                                    </div>
                                </td>
                                <td class="px-4 sm:px-5 py-4">
                                    <select wire:change="assignTechnician({{ $req->id }}, $event.target.value)"
                                            class="text-xs font-semibold rounded-lg border-slate-300 py-1.5 px-2.5 max-w-[200px]">
                                        <option value="">Sin asignar</option>
                                        @foreach ($technicians as $tech)
                                            <option value="{{ $tech->id }}" @selected($req->technician_id === $tech->id)>
                                                {{ $tech->name }} ({{ $tech->specialty }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 sm:px-5 py-4">
                                    <select wire:change="updateRequestStatus({{ $req->id }}, $event.target.value)"
                                            class="text-xs font-semibold rounded-lg border-slate-300 py-1.5 px-2.5">
                                        @foreach (DiagnosticStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected($req->status === $status)>
                                                {{ $status->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                                    Aún no hay solicitudes de diagnóstico registradas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ==================== TAB 2: RUBROS Y EQUIPOS ==================== --}}
    @if ($activeTab === 'categories')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 min-w-0">
            {{-- Columna Izquierda: Rubros Principales --}}
            <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5 min-w-0">
                <h3 class="text-lg font-bold text-slate-900">Rubros de Servicio (Ej. Refrigeración, Electricidad)</h3>

                <form wire:submit="saveCategory" class="space-y-3 bg-slate-50 p-4 rounded-lg border border-slate-200">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre del Rubro *</label>
                            <input type="text" wire:model="categoryName" placeholder="Ej. Electricidad"
                                   class="w-full rounded-lg border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Etiqueta Badge</label>
                            <input type="text" wire:model="categoryBadge" placeholder="Ej. ELECTRICIDAD"
                                   class="w-full rounded-lg border-slate-300 text-sm">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                            <input type="checkbox" wire:model="categoryActive" class="rounded text-brand-primary">
                            Activo en pantalla
                        </label>
                        <div class="flex gap-2">
                            @if ($editingCategoryId)
                                <button type="button" wire:click="resetCategoryForm" class="px-3 py-1.5 text-xs font-semibold text-slate-600">Cancelar</button>
                            @endif
                            <button type="submit" class="px-4 py-2 rounded-lg bg-brand-primary text-white text-xs font-bold hover:bg-sky-600 cursor-pointer">
                                {{ $editingCategoryId ? 'Actualizar Rubro' : 'Agregar Rubro' }}
                            </button>
                        </div>
                    </div>
                </form>

                <div class="divide-y divide-slate-100">
                    @foreach ($categories as $cat)
                        <div class="py-3 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 sm:gap-3 min-w-0">
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-slate-900 text-sm break-words">{{ $cat->name }}</div>
                                <div class="text-xs text-slate-500">{{ $cat->items_count }} equipos/trabajos • {{ $cat->is_active ? 'Activo' : 'Oculto' }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" wire:click="editCategory({{ $cat->id }})" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 cursor-pointer">Editar</button>
                                <button type="button" wire:click="confirmDelete('category', {{ $cat->id }}, '{{ addslashes($cat->name) }}')" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 cursor-pointer">Eliminar</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Columna Derecha: Equipos / Trabajos dentro del Rubro --}}
            <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5 min-w-0">
                <h3 class="text-lg font-bold text-slate-900">Equipos o Servicios Específicos</h3>

                <form wire:submit="saveItem" class="space-y-3 bg-slate-50 p-4 rounded-lg border border-slate-200">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Rubro al que pertenece *</label>
                        <select wire:model.live="selectedCategoryIdForItem" class="w-full rounded-lg border-slate-300 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Equipo / Trabajo *</label>
                            <input type="text" wire:model="itemName" placeholder="Ej. Aire Acondicionado Split"
                                   class="w-full rounded-lg border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Revisión Base ($)</label>
                            <input type="number" step="0.01" wire:model="itemBaseFee"
                                   class="w-full rounded-lg border-slate-300 text-sm">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                            <input type="checkbox" wire:model="itemActive" class="rounded text-brand-primary">
                            Visible para clientes
                        </label>
                        <div class="flex gap-2">
                            @if ($editingItemId)
                                <button type="button" wire:click="resetItemForm" class="px-3 py-1.5 text-xs font-semibold text-slate-600">Cancelar</button>
                            @endif
                            <button type="submit" class="px-4 py-2 rounded-lg bg-brand-primary text-white text-xs font-bold hover:bg-sky-600 cursor-pointer">
                                {{ $editingItemId ? 'Actualizar Equipo' : 'Agregar Equipo' }}
                            </button>
                        </div>
                    </div>
                </form>

                <div class="divide-y divide-slate-100">
                    @foreach ($items as $item)
                        <div class="py-3 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 sm:gap-3 min-w-0">
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-slate-900 text-sm break-words">{{ $item->name }}</div>
                                <div class="text-xs text-slate-500">Base visita: ${{ number_format($item->base_fee_usd, 2) }} • {{ $item->is_active ? 'Activo' : 'Oculto' }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" wire:click="editItem({{ $item->id }})" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 cursor-pointer">Editar</button>
                                <button type="button" wire:click="confirmDelete('item', {{ $item->id }}, '{{ addslashes($item->name) }}')" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 cursor-pointer">Eliminar</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== TAB 3: FALLAS Y PRECIOS ==================== --}}
    @if ($activeTab === 'issues')
        <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5 min-w-0">
            <h3 class="text-lg font-bold text-slate-900">Tabulador de Fallas y Presupuestos Estimados (USD)</h3>

            <form wire:submit="saveIssue" class="grid grid-cols-1 md:grid-cols-12 gap-3 bg-slate-50 p-4 rounded-lg border border-slate-200 items-end">
                <div class="md:col-span-3 min-w-0">
                    <label for="issue-item-select" class="block text-xs font-semibold text-slate-700 mb-1">Equipo / Servicio *</label>
                    <select id="issue-item-select" wire:model.live="selectedItemIdForIssue" class="w-full min-w-0 rounded-lg border-slate-300 text-sm">
                        @foreach ($allItems as $itm)
                            <option value="{{ $itm->id }}">{{ $itm->category?->name }} → {{ $itm->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 min-w-0">
                    <label for="issue-name-input" class="block text-xs font-semibold text-slate-700 mb-1">Falla o Requerimiento *</label>
                    <input id="issue-name-input" type="text" wire:model="issueName" placeholder="Ej. No enfría / Falta de gas"
                        class="w-full min-w-0 rounded-lg border-slate-300 text-sm">
                </div>

                <div class="md:col-span-2 min-w-0">
                    <label for="issue-min-input" class="block text-xs font-semibold text-slate-700 mb-1">Mín ($)</label>
                    <input id="issue-min-input" data-decimals="2" type="number" step="0.01" min="0" wire:model="issueMinUsd"
                        class="w-full min-w-0 rounded-lg border-slate-300 text-sm tabular-nums">
                </div>

                <div class="md:col-span-2 min-w-0">
                    <label for="issue-max-input" class="block text-xs font-semibold text-slate-700 mb-1">Máx ($)</label>
                    <input id="issue-max-input" data-decimals="2" type="number" step="0.01" min="0" wire:model="issueMaxUsd"
                        class="w-full min-w-0 rounded-lg border-slate-300 text-sm tabular-nums">
                </div>

                <div class="md:col-span-2 flex gap-2 min-w-0">
                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-brand-primary text-white text-xs font-bold hover:bg-sky-600 cursor-pointer whitespace-nowrap">
                        {{ $editingIssueId ? 'Guardar' : 'Agregar' }}
                    </button>
                </div>
            </form>

            <div class="divide-y divide-slate-100">
                @forelse ($issues as $iss)
                    <div class="py-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 sm:gap-4 min-w-0">
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-900 text-sm break-words">{{ $iss->name }}</div>
                            <div class="text-xs text-slate-500">Rango estimado: ${{ number_format($iss->estimated_min_usd, 2) }} – ${{ number_format($iss->estimated_max_usd, 2) }} USD</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" wire:click="editIssue({{ $iss->id }})" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 cursor-pointer">Editar</button>
                            <button type="button" wire:click="confirmDelete('issue', {{ $iss->id }}, '{{ addslashes($iss->name) }}')" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 cursor-pointer">Eliminar</button>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">Este equipo aún no tiene fallas configuradas.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- ==================== TAB 4: UBICACIONES / ZONAS ==================== --}}
    @if ($activeTab === 'zones')
        <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5 min-w-0">
            <h3 class="text-lg font-bold text-slate-900">Zonas de Cobertura y Traslado</h3>

            <form wire:submit="saveZone" class="grid grid-cols-1 md:grid-cols-12 gap-3 bg-slate-50 p-4 rounded-lg border border-slate-200 items-end">
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ciudad *</label>
                    <input type="text" wire:model="zoneCity" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div class="md:col-span-5">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sector / Urbanización *</label>
                    <input type="text" wire:model="zoneName" placeholder="Ej. Casco Central" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Recargo ($)</label>
                    <input type="number" step="0.01" wire:model="zoneSurcharge" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-brand-primary text-white text-xs font-bold hover:bg-sky-600 cursor-pointer">
                        {{ $editingZoneId ? 'Guardar' : 'Agregar Zona' }}
                    </button>
                </div>
            </form>

            <div class="divide-y divide-slate-100">
                @foreach ($zones as $z)
                    <div class="py-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 sm:gap-3 min-w-0">
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-900 text-sm break-words">{{ $z->city }} • {{ $z->zone_name }}</div>
                            <div class="text-xs text-slate-500">Recargo traslado: ${{ number_format($z->surcharge_usd, 2) }} USD</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" wire:click="editZone({{ $z->id }})" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 cursor-pointer">Editar</button>
                            <button type="button" wire:click="confirmDelete('zone', {{ $z->id }}, '{{ addslashes($z->zone_name) }}')" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 cursor-pointer">Eliminar</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ==================== TAB 5: TASA BCV Y AJUSTES ==================== --}}
    @if ($activeTab === 'settings')
        <form wire:submit="saveGeneralSettings" class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5 max-w-3xl min-w-0">
            <h3 class="text-lg font-bold text-slate-900">Tasa BCV e Identidad del Negocio</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tasa BCV del día (Bs. / USD) *</label>
                    <input type="number" step="0.01" wire:model="bcvRate" class="w-full rounded-lg border-slate-300 text-sm font-bold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp de Recepción (con código país)</label>
                    <input type="text" wire:model="whatsappNumber" placeholder="584140000000" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nombre de la Empresa *</label>
                    <input type="text" wire:model="businessName" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ciudad Sede *</label>
                    <input type="text" wire:model="businessCity" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Descripción / Especialidades en Header</label>
                    <input type="text" wire:model="businessTagline" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Horario de Atención en Header</label>
                    <input type="text" wire:model="businessSchedule" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-primary text-white text-sm font-bold hover:bg-sky-600 shadow-sm cursor-pointer">
                    Guardar Configuración y Actualizar Tasa
                </button>
            </div>
        </form>
    @endif

    {{-- ==================== TAB 6: PERSONAL TÉCNICO ==================== --}}
    @if ($activeTab === 'technicians')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 min-w-0">
            <form wire:submit="createTechnician" class="lg:col-span-5 bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 h-fit min-w-0">
                <h3 class="text-lg font-bold text-slate-900">Registrar Nuevo Técnico</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nombre Completo *</label>
                    <input type="text" wire:model="techName" placeholder="Ej. José Morales" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Especialidad *</label>
                    <input type="text" wire:model="techSpecialty" placeholder="Ej. Refrigeración y Electricidad" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Teléfono / WhatsApp *</label>
                        <input type="text" wire:model="techPhone" placeholder="0414-0000000" class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Contraseña Acceso *</label>
                        <input type="password" wire:model="techPassword" class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Correo de Acceso *</label>
                    <input type="email" wire:model="techEmail" placeholder="tecnico@generalservicemorales.com" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-brand-primary text-white text-sm font-bold hover:bg-sky-600 cursor-pointer">
                    Crear Cuenta de Técnico
                </button>
            </form>

            <div class="lg:col-span-7 bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 min-w-0">
                <h3 class="text-lg font-bold text-slate-900">Personal Técnico Activo</h3>
                <div class="divide-y divide-slate-100">
                    @forelse ($technicians as $tech)
                        <div class="py-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 sm:gap-3 min-w-0">
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-slate-900 text-sm break-words">{{ $tech->name }}</div>
                                <div class="text-xs text-slate-500 break-words">{{ $tech->specialty }} • {{ $tech->phone }} • {{ $tech->email }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 shrink-0">Activo</span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">Aún no hay técnicos registrados.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== TAB 7: CATÁLOGO / REPUESTOS ==================== --}}
    @if ($activeTab === 'products')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 min-w-0">
            {{-- Columna Izquierda: Formulario de Producto --}}
            <form wire:submit="saveProduct" class="lg:col-span-5 bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 h-fit min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-lg font-bold text-slate-900">
                        {{ $editingProductId ? 'Editar Producto' : 'Nuevo Repuesto / Material' }}
                    </h3>
                    @if ($editingProductId)
                        <button type="button" wire:click="resetProductForm"
                                class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">
                            + Nuevo
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Rubro / Categoría</label>
                        <select wire:model="productCategoryId" class="w-full rounded-lg border-slate-300 text-sm">
                            <option value="">General</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Código SKU (Opcional)</label>
                        <input type="text" wire:model="productSku" placeholder="Ej. CAP-35UF"
                               class="w-full rounded-lg border-slate-300 text-sm uppercase">
                        @error('productSku') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nombre del Producto / Repuesto *</label>
                    <input type="text" wire:model="productName" placeholder="Ej. Capacitor Dual 35+5 uF 440V"
                           class="w-full rounded-lg border-slate-300 text-sm">
                    @error('productName') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Marca</label>
                        <input type="text" wire:model="productBrand" placeholder="Ej. Titan / Genérico"
                               class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Precio (USD) *</label>
                        <input type="number" step="0.01" wire:model="productPriceUsd"
                               class="w-full rounded-lg border-slate-300 text-sm font-bold">
                        @error('productPriceUsd') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Stock *</label>
                        <input type="number" wire:model="productStock"
                               class="w-full rounded-lg border-slate-300 text-sm font-bold">
                        @error('productStock') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Descripción / Especificaciones</label>
                    <textarea wire:model="productDescription" rows="2"
                              placeholder="Ej. Compatible con aires Split de 12.000 a 18.000 BTU..."
                              class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" wire:model="productActive" class="rounded text-brand-primary">
                        Visible en Tienda
                    </label>

                    <div class="flex gap-2">
                        @if ($editingProductId)
                            <button type="button" wire:click="resetProductForm"
                                    class="px-3 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                                Cancelar
                            </button>
                        @endif
                        <button type="submit"
                                class="px-5 py-2.5 rounded-lg bg-brand-primary text-white text-xs font-extrabold hover:bg-sky-600 shadow-xs cursor-pointer">
                            {{ $editingProductId ? 'Actualizar Producto' : 'Guardar Producto' }}
                        </button>
                    </div>
                </div>
            </form>

            {{-- Columna Derecha: Inventario Registrado --}}
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden min-w-0">
                <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-lg font-bold text-slate-900">Inventario en Catálogo ({{ $products->count() }})</h3>
                    <span class="text-xs text-slate-500">Tasa BCV: Bs. {{ number_format($bcvRate, 2, ',', '.') }}</span>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($products as $prod)
                        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0 hover:bg-slate-50/70">
                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-extrabold text-sm text-slate-900 break-words">{{ $prod->name }}</span>
                                    @if ($prod->sku)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">
                                            {{ $prod->sku }}
                                        </span>
                                    @endif
                                    @if (! $prod->is_active)
                                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                            Oculto
                                        </span>
                                    @endif
                                </div>

                                <div class="text-xs text-slate-500">
                                    {{ $prod->category?->name ?? 'General' }}
                                    @if ($prod->brand) • Marca: {{ $prod->brand }} @endif
                                    • Stock: <strong class="{{ $prod->stock > 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $prod->stock }} und.</strong>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0">
                                <div class="text-left sm:text-right">
                                    <div class="font-extrabold text-sm text-slate-900">${{ number_format($prod->price_usd, 2) }} USD</div>
                                    <div class="text-[11px] font-semibold text-brand-primary">
                                        Bs. {{ number_format($prod->price_usd * $bcvRate, 2, ',', '.') }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <button type="button" wire:click="editProduct({{ $prod->id }})"
                                            class="px-2.5 py-1.5 text-xs font-bold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 cursor-pointer">
                                        Editar
                                    </button>
                                    <button type="button" wire:click="confirmDelete('product', {{ $prod->id }}, '{{ addslashes($prod->name) }}')"
                                            class="px-2.5 py-1.5 text-xs font-bold rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 cursor-pointer">
                                        Eliminar
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-10 text-center text-sm text-slate-500">
                            Aún no has cargado productos o repuestos en el catálogo.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== TAB 8: PEDIDOS TIENDA ==================== --}}
    @if ($activeTab === 'orders')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden min-w-0">
            <div class="p-4 sm:p-6 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-900">Pedidos de Repuestos Recibidos</h3>
                <p class="text-xs text-slate-500">El stock se descuenta únicamente al marcar el pedido como Confirmado o Entregado.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Código</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Cliente</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Productos</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Total</th>
                            <th class="px-4 sm:px-5 py-3.5 whitespace-nowrap">Estado / Inventario</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($orders as $ord)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 sm:px-5 py-3.5 font-extrabold text-brand-primary whitespace-nowrap">{{ $ord->code }}</td>
                                <td class="px-4 sm:px-5 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $ord->customer_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $ord->customer_phone }} • {{ $ord->delivery_type === 'pickup' ? 'Retiro' : 'Delivery' }}</div>
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs text-slate-700">
                                    @foreach ($ord->items as $it)
                                        <div>{{ $it->quantity }}x {{ $it->product_name }}</div>
                                    @endforeach
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap">${{ number_format($ord->total_usd, 2) }} USD</td>
                                <td class="px-4 sm:px-5 py-3.5">
                                    <select wire:change="updateOrderStatus({{ $ord->id }}, $event.target.value)"
                                            class="text-xs font-bold rounded-lg border-slate-300 py-1.5 px-2.5">
                                        <option value="pending" @selected($ord->status === 'pending')>Pendiente (Sin descontar)</option>
                                        <option value="confirmed" @selected($ord->status === 'confirmed')>Confirmado (Descuenta stock)</option>
                                        <option value="delivered" @selected($ord->status === 'delivered')>Entregado</option>
                                        <option value="cancelled" @selected($ord->status === 'cancelled')>Cancelado (Restaura stock)</option>
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-slate-500 text-sm">Aún no hay pedidos registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ==================== MODAL DE CONFIRMACIÓN DE ELIMINACIÓN ==================== --}}
    @if ($confirmDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-lg border border-slate-200 space-y-4">
                <h4 class="text-lg font-extrabold text-slate-900">Confirmar Eliminación</h4>
                <p class="text-sm text-slate-600 break-words">
                    ¿Estás seguro de que deseas eliminar <strong>{{ $deleteTargetLabel }}</strong>? Esta acción no se puede deshacer.
                </p>
                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="$set('confirmDeleteModal', false)"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" wire:click="executeDelete"
                            class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-bold hover:bg-rose-700 cursor-pointer">
                        Sí, Eliminar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>