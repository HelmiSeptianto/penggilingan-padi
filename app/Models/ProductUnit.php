<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'unit_id',
        'kg_per_unit',
        'is_purchase_unit',
        'is_sale_unit',
        'is_default_sale_unit',
    ];

    protected function casts(): array
    {
        return [
            'kg_per_unit' => 'decimal:3',
            'is_purchase_unit' => 'boolean',
            'is_sale_unit' => 'boolean',
            'is_default_sale_unit' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
