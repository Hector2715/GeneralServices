<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
    'user_id',
    'code',
    'customer_name',
    'customer_phone',
    'delivery_type',
    'delivery_address',
    'total_usd',
    'exchange_rate_snapshot',
    'status',
    'stock_deducted',
    'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_usd' => 'decimal:2',
            'exchange_rate_snapshot' => 'decimal:4',
            'stock_deducted' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}