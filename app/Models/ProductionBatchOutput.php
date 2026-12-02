<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionBatchOutput extends Model
{
    protected $fillable = ['production_batch_id', 'product_id', 'quantity_kg', 'estimated_sale_price_per_kg', 'allocated_cost_total', 'unit_cost_per_kg'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductionBatch::class, 'production_batch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
