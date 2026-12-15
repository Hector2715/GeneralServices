<?php

namespace App\Services\Diagnostic;

use App\Enums\DiagnosticStatus;
use App\Models\DiagnosticRequest;
use App\Models\ServiceIssue;
use App\Models\ServiceItem;
use App\Models\ServiceZone;
use App\Services\Currency\BcvRateService;
use Illuminate\Support\Str;

class DiagnosticQuoteService
{
    public function __construct(
        private readonly BcvRateService $bcvRateService
    ) {}

    public function calculateEstimate(?int $itemId, array $issueIds = [], ?int $zoneId = null): array
    {
        $rate = $this->bcvRateService->getCurrentRate();
        $item = $itemId ? ServiceItem::find($itemId) : null;
        $zone = $zoneId ? ServiceZone::find($zoneId) : null;
        $issues = ! empty($issueIds) ? ServiceIssue::whereIn('id', $issueIds)->get() : collect();

        $baseFee = $item ? (float) $item->base_fee_usd : 0.0;
        $zoneSurcharge = $zone ? (float) $zone->surcharge_usd : 0.0;

        $issuesMin = (float) $issues->sum('estimated_min_usd');
        $issuesMax = (float) $issues->sum('estimated_max_usd');

        // Si no seleccionó fallas del catálogo (ej. servicio personalizado), se usa la tarifa base de visita
        $minUsd = $issues->isNotEmpty()
            ? ($issuesMin + $zoneSurcharge)
            : ($baseFee + $zoneSurcharge);

        $maxUsd = $issues->isNotEmpty()
            ? ($issuesMax + $zoneSurcharge)
            : ($baseFee + $zoneSurcharge);

        return [
            'min_usd' => round($minUsd, 2),
            'max_usd' => round($maxUsd, 2),
            'min_bs' => $this->bcvRateService->toBolivares($minUsd, $rate),
            'max_bs' => $this->bcvRateService->toBolivares($maxUsd, $rate),
            'rate' => $rate,
            'is_custom_quote' => $item === null || $issues->isEmpty(),
        ];
    }

    public function createRequest(array $data): DiagnosticRequest
    {
        $estimate = $this->calculateEstimate(
            $data['service_item_id'] ?? null,
            $data['selected_issue_ids'] ?? [],
            $data['service_zone_id'] ?? null
        );

        return DiagnosticRequest::create([
            'code' => 'GSM-' . now()->format('Y') . '-' . strtoupper(Str::random(5)),
            'user_id' => auth()->id(),
            'service_category_id' => $data['service_category_id'] ?? null,
            'service_item_id' => $data['service_item_id'] ?? null,
            'custom_service_text' => $data['custom_service_text'] ?? null,
            'selected_issue_ids' => $data['selected_issue_ids'] ?? [],
            'custom_issue_description' => $data['custom_issue_description'] ?? null,
            'service_zone_id' => $data['service_zone_id'] ?? null,
            'address_details' => $data['address_details'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'estimated_min_usd' => $estimate['min_usd'],
            'estimated_max_usd' => $estimate['max_usd'],
            'exchange_rate_snapshot' => $estimate['rate'],
            'status' => DiagnosticStatus::Pending,
        ]);
    }
}