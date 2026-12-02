<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private readonly StockMovementService $stock) {}

    public function create(array $data, User $user): Purchase
    {
        return DB::transaction(function () use ($data, $user): Purchase {
            $purchase = Purchase::create([
                'purchase_number' => $this->nextNumber(),
                'supplier_id' => $data['supplier_id'],
                'purchased_at' => $data['purchased_at'],
                'status' => 'draft',
                'total_amount' => 0,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $total = 0;

            foreach ($data['items'] as $itemData) {
                $productUnit = ProductUnit::with('product')->findOrFail($itemData['product_unit_id']);

                if (! $productUnit->is_purchase_unit || $productUnit->product->category !== 'gabah') {
                    throw ValidationException::withMessages([
                        'items' => 'Satuan yang dipilih harus merupakan satuan pembelian gabah.',
                    ]);
                }

                $gross = isset($itemData['gross_weight_kg']) ? (float) $itemData['gross_weight_kg'] : null;
                $tare = isset($itemData['tare_weight_kg']) ? (float) $itemData['tare_weight_kg'] : 0;

                if ($gross !== null) {
                    $quantityKg = $gross - $tare;
                } else {
                    $quantityKg = (float) $itemData['quantity'] * (float) $productUnit->kg_per_unit;
                }

                if ($quantityKg <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Berat bersih gabah harus lebih dari 0 kg.',
                    ]);
                }

                $lineTotal = round($quantityKg * (float) $itemData['unit_price_per_kg'], 2);
                $total += $lineTotal;

                $purchase->items()->create([
                    'product_id' => $productUnit->product_id,
                    'product_unit_id' => $productUnit->id,
                    'quantity' => $itemData['quantity'],
                    'quantity_kg' => round($quantityKg, 3),
                    'gross_weight_kg' => $gross,
                    'tare_weight_kg' => $tare,
                    'moisture_percent' => $itemData['moisture_percent'] ?? null,
                    'quality' => $itemData['quality'] ?? null,
                    'unit_price_per_kg' => $itemData['unit_price_per_kg'],
                    'line_total' => $lineTotal,
                ]);
            }

            $purchase->update(['total_amount' => round($total, 2)]);

            $initialPayment = (float) ($data['initial_payment'] ?? 0);
            if ($initialPayment > $total) {
                throw ValidationException::withMessages([
                    'initial_payment' => 'Pembayaran awal tidak boleh melebihi total pembelian.',
                ]);
            }

            if ($data['action'] === 'post') {
                $this->post($purchase, $initialPayment, $user);
            }

            return $purchase->fresh(['supplier', 'items.product', 'payments.cashTransaction']);
        });
    }

    public function post(Purchase $purchase, float $paymentAmount, User $user): void
    {
        if ($purchase->status !== 'draft') {
            throw ValidationException::withMessages([
                'purchase' => 'Pembelian hanya dapat diposting dari status draft.',
            ]);
        }

        foreach ($purchase->items as $item) {
            $this->stock->add(
                productId: $item->product_id,
                quantityKg: (float) $item->quantity_kg,
                unitCostPerKg: (float) $item->unit_price_per_kg,
                movementType: 'purchase_in',
                sourceType: Purchase::class,
                sourceId: $purchase->id,
                notes: "Pembelian {$purchase->purchase_number}",
                user: $user,
            );
        }

        $purchase->update(['status' => 'posted']);

        if ($paymentAmount > 0) {
            $this->recordPayment($purchase, $paymentAmount, $user);
        }
    }

    public function recordPayment(Purchase $purchase, float $amount, User $user): void
    {
        if ($purchase->status !== 'posted') {
            throw ValidationException::withMessages([
                'purchase' => 'Pembayaran hanya dapat dicatat setelah pembelian diposting.',
            ]);
        }

        $paid = $purchase->paidAmount();
        if ($amount <= 0 || $paid + $amount > (float) $purchase->total_amount) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran tidak valid atau melebihi sisa hutang.',
            ]);
        }

        $cash = CashTransaction::create([
            'direction' => 'out',
            'category' => 'Pembelian gabah',
            'amount' => $amount,
            'payment_method' => 'tunai',
            'reference_number' => $purchase->purchase_number,
            'occurred_at' => now(),
            'description' => "Pembayaran pembelian {$purchase->purchase_number}",
            'recorded_by' => $user->id,
        ]);

        PurchasePayment::create([
            'purchase_id' => $purchase->id,
            'cash_transaction_id' => $cash->id,
            'recorded_by' => $user->id,
        ]);
    }

    private function nextNumber(): string
    {
        $date = now()->format('Ymd');

        return 'PB-'.$date.'-'.str_pad((string) ((Purchase::whereDate('created_at', now()->toDateString())->count()) + 1), 4, '0', STR_PAD_LEFT);
    }
}
