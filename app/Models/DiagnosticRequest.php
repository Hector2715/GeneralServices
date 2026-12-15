<?php

namespace App\Models;

use App\Enums\DiagnosticStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosticRequest extends Model
{
    protected $fillable = [
        'code', 'user_id', 'technician_id', 'service_category_id', 'service_item_id',
        'custom_service_text', 'selected_issue_ids', 'custom_issue_description',
        'service_zone_id', 'address_details', 'latitude', 'longitude',
        'customer_name', 'customer_phone', 'estimated_min_usd', 'estimated_max_usd',
        'exchange_rate_snapshot', 'status', 'admin_notes',
        'technical_report', 'final_amount_usd'
    ];

    protected function casts(): array
    {
        return [
            'selected_issue_ids' => 'array',
            'final_amount_usd' => 'decimal:2',
            'estimated_min_usd' => 'decimal:2',
            'estimated_max_usd' => 'decimal:2',
            'exchange_rate_snapshot' => 'decimal:4',
            'status' => DiagnosticStatus::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ServiceItem::class, 'service_item_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ServiceZone::class, 'service_zone_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getSelectedIssuesListAttribute()
    {
        if (empty($this->selected_issue_ids)) {
            return collect();
        }
        return ServiceIssue::whereIn('id', $this->selected_issue_ids)->get();
    }
}