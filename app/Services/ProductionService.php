<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionService
{
    public function __construct(private readonly StockMovementService $stock) {}

    public function create(array $data, User $user): ProductionBatch
    {
        return DB::transaction(function () use ($data, $user): ProductionBatch {
            $batch = ProductionBatch::create([
                'batch_number' => $this->nextNumber(),
                'produced_at' => $data['produced_at'],
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $inputCost = 0.0;
            foreach ($data['inputs'] as $input) {
                $product = Product::findOrFail($input['product_id']);
                if ($product->category !== 'gabah') {
                    throw ValidationException::withMessages([
                        'inputs' => 'Input produksi hanya boleh berisi produk kategori gabah.',
                    ]);
                }

                $quantityKg = (float) $input['quantity_kg'];
                $costPerKg = $this->stock->weightedAverageCostPerKg($product->id);
                $totalCost = round($quantityKg * $costPerKg, 2);
                $inputCost += $totalCost;

                $batch->inputs()->create([
                    'product_id' => $product->id,
                    'quantity_kg' => $quantityKg,
                    'unit_cost_per_kg' => $costPerKg,
                    'total_cost' => $totalCost,
                ]);
            }

            $outputValue = 0.0;
            foreach ($data['outputs'] as $output) {
                $product = Product::findOrFail($output['product_id']);
                if ($product->category === 'gabah') {
                    throw ValidationException::withMessages([
                        'outputs' => 'Output produksi tidak boleh berisi gabah.',
                    ]);
                }

                $quantityKg = (float) $output['quantity_kg'];
                $pricePerKg = (float) $output['estimated_sale_price_per_kg'];
                $outputValue += $quantityKg * $pricePerKg;

                $batch->outputs()->create([
                    'product_id' => $product->id,
                    'quantity_kg' => $quantityKg,
                    'estimated_sale_price_per_kg' => $pricePerKg,
                    'allocated_cost_total' => 0,
                    'unit_cost_per_kg' => 0,
                ]);
            }

            foreach ($data['costs'] ?? [] as $cost) {
                $batch->costs()->create([
                    'category' => $cost['category'],
                    'description' => $cost['description'] ?? null,
                    'amount' => $cost['amount'],
                ]);
            }

            if (($data['action'] ?? 'draft') === 'post') {
                $this->post($batch, $user);
            }

            return $batch->fresh(['inputs.product', 'outputs.product', 'costs']);
        });
    }

    public function post(ProductionBatch $batch, User $user): void
    {
        if ($batch->status !== 'draft') {
            throw ValidationException::withMessages([
                'batch' => 'Batch hanya dapat diposting dari status draft.',
            ]);
        }

        foreach ($batch->inputs as $input) {
            $available = $this->stock->balanceKg($input->product_id);
            if ($available + 0.0001 < (float) $input->quantity_kg) {
                throw ValidationException::withMessages([
                    'inputs' => "Stok gabah tidak cukup. Tersedia {$available} kg.",
                ]);
            }
        }

        $totalInputCost = (float) $batch->inputs()->sum('total_cost');
        $processCost = (float) $batch->costs()->sum('amount');
        $totalCost = $totalInputCost + $processCost;

        foreach ($batch->inputs as $input) {
            $this->stock->add(
                productId: $input->product_id,
                quantityKg: -(float) $input->quantity_kg,
                unitCostPerKg: 0,
                movementType: 'production_out',
                sourceType: ProductionBatch::class,
                sourceId: $batch->id,
                notes: "Input produksi {$batch->batch_number}",
                user: $user,
            );
        }

        $totalOutputValue = (float) $batch->outputs()
            ->get()
            ->sum(fn ($output) => (float) $output->quantity_kg * (float) $output->estimated_sale_price_per_kg);

        if ($totalOutputValue <= 0) {
            throw ValidationException::withMessages([
                'outputs' => 'Nilai estimasi output harus lebih dari 0 untuk alokasi biaya.',
            ]);
        }

        foreach ($batch->outputs as $output) {
            $outputValue = (float) $output->quantity_kg * (float) $output->estimated_sale_price_per_kg;
            $allocatedCost = round($totalCost * $outputValue / $totalOutputValue, 2);
            $unitCost = (float) $output->quantity_kg > 0
                ? round($allocatedCost / (float) $output->quantity_kg, 2)
                : 0;

            $output->update([
                'allocated_cost_total' => $allocatedCost,
                'unit_cost_per_kg' => $unitCost,
            ]);

            $this->stock->add(
                productId: $output->product_id,
                quantityKg: (float) $output->quantity_kg,
                unitCostPerKg: $unitCost,
                movementType: 'production_in',
                sourceType: ProductionBatch::class,
                sourceId: $batch->id,
                notes: "Output produksi {$batch->batch_number}",
                user: $user,
            );
        }

        foreach ($batch->costs as $cost) {
            if (! $cost->cash_transaction_id) {
                $cash = CashTransaction::create([
                    'direction' => 'out',
                    'category' => 'Biaya produksi',
                    'amount' => $cost->amount,
                    'payment_method' => 'tunai',
                    'reference_number' => $batch->batch_number,
                    'occurred_at' => now(),
                    'description' => "{$cost->category}: {$cost->description}",
                    'recorded_by' => $user->id,
                ]);

                $cost->update(['cash_transaction_id' => $cash->id]);
            }
        }

        $batch->update(['status' => 'posted']);
    }

    private function nextNumber(): string
    {
        $date = now()->format('Ymd');
        $count = ProductionBatch::whereDate('created_at', now()->toDateString())->count() + 1;

        return 'GL-'.$date.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
