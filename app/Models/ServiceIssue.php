<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceIssue extends Model
{
    protected $fillable = [
        'service_item_id', 'name', 'hint',
        'estimated_min_usd', 'estimated_max_usd', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'estimated_min_usd' => 'decimal:2',
            'estimated_max_usd' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ServiceItem::class, 'service_item_id');
    }
}