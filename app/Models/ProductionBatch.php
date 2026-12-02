<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionBatch extends Model
{
    protected $fillable = ['batch_number', 'produced_at', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['produced_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function inputs(): HasMany
    {
        return $this->hasMany(ProductionBatchInput::class);
    }

    public function outputs(): HasMany
    {
        return $this->hasMany(ProductionBatchOutput::class);
    }

    public function costs(): HasMany
    {
        return $this->hasMany(ProductionBatchCost::class);
    }

    public function inputKg(): float
    {
        return (float) $this->inputs()->sum('quantity_kg');
    }

    public function outputKg(): float
    {
        return (float) $this->outputs()->sum('quantity_kg');
    }

    public function yieldPercent(): float
    {
        $input = $this->inputKg();

        return $input > 0 ? round($this->outputKg() / $input * 100, 2) : 0;
    }

    public function shrinkKg(): float
    {
        return round(max($this->inputKg() - $this->outputKg(), 0), 3);
    }
}
