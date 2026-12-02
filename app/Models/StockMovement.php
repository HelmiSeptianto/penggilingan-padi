<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'movement_type',
        'quantity_kg',
        'unit_cost_per_kg',
        'source_type',
        'source_id',
        'notes',
        'recorded_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_kg' => 'decimal:3',
            'unit_cost_per_kg' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
