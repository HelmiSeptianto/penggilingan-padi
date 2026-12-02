<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    private const ALLOWED_MOVEMENT_TYPES = [
        'purchase_in',
        'production_in',
        'production_out',
        'sale_out',
        'adjustment_in',
        'adjustment_out',
    ];

    public function balanceKg(int $productId): float
    {
        return (float) DB::table('stock_movements')
            ->where('product_id', $productId)
            ->sum('quantity_kg');
    }

    public function weightedAverageCostPerKg(int $productId): float
    {
        $remainingKg = 0.0;
        $remainingValue = 0.0;

        $movements = DB::table('stock_movements')
            ->where('product_id', $productId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($movements as $movement) {
            $quantity = (float) $movement->quantity_kg;
            $cost = (float) $movement->unit_cost_per_kg;

            if ($quantity >= 0) {
                $remainingKg += $quantity;
                $remainingValue += $quantity * $cost;
            } else {
                $outKg = abs($quantity);
                $outValue = $outKg * ($remainingKg > 0 ? $remainingValue / $remainingKg : 0);
                $remainingKg = max($remainingKg - $outKg, 0);
                $remainingValue = max($remainingValue - $outValue, 0);
            }
        }

        return $remainingKg > 0 ? $remainingValue / $remainingKg : 0;
    }

    public function add(
        int $productId,
        float $quantityKg,
        float $unitCostPerKg,
        string $movementType,
        ?string $sourceType,
        ?int $sourceId,
        ?string $notes,
        User $user,
    ): void {
        if (! in_array($movementType, self::ALLOWED_MOVEMENT_TYPES, true)) {
            throw ValidationException::withMessages([
                'movement_type' => 'Jenis pergerakan stok tidak dikenal.',
            ]);
        }

        if (abs($quantityKg) < 0.0001) {
            throw ValidationException::withMessages([
                'quantity_kg' => 'Jumlah pergerakan stok harus lebih dari 0 kg.',
            ]);
        }

        if ($quantityKg < 0 && $movementType !== 'production_out' && $movementType !== 'sale_out' && $movementType !== 'adjustment_out') {
            throw ValidationException::withMessages([
                'movement_type' => 'Jenis movement ini tidak boleh mempunyai kuantitas negatif.',
            ]);
        }

        if ($quantityKg < 0 && $this->balanceKg($productId) + $quantityKg < -0.0001) {
            throw ValidationException::withMessages([
                'quantity_kg' => 'Stok tersedia tidak cukup untuk pergerakan keluar.',
            ]);
        }

        DB::table('stock_movements')->insert([
            'product_id' => $productId,
            'movement_type' => $movementType,
            'quantity_kg' => $quantityKg,
            'unit_cost_per_kg' => $unitCostPerKg,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'notes' => $notes,
            'recorded_by' => $user->id,
            'created_at' => now(),
        ]);
    }
}
