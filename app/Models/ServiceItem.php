<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceItem extends Model
{
    protected $fillable = [
        'service_category_id', 'name', 'badge_label', 'icon',
        'description', 'base_fee_usd', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_fee_usd' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(ServiceIssue::class)->orderBy('sort_order');
    }

    public function activeIssues(): HasMany
    {
        return $this->hasMany(ServiceIssue::class)->where('is_active', true)->orderBy('sort_order');
    }
}