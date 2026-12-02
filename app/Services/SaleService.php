<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private readonly StockMovementService $stock) {}

    public function create(array $data, User $user): Sale
    {
        return DB::transaction(function () use ($data, $user): Sale {
            $sale = Sale::create([
                'invoice_number' => $this->nextNumber(),
                'customer_id' => $data['customer_id'] ?? null,
                'sold_at' => $data['sold_at'],
                'due_date' => $data['payment_type'] === 'tempo' ? $data['due_date'] : null,
                'status' => 'draft',
                'subtotal' => 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'total_amount' => 0,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $subtotal = 0;

            foreach ($data['items'] as $itemData) {
                $productUnit = ProductUnit::with('product')->findOrFail($itemData['product_unit_id']);
                $product = $productUnit->product;

                if (! $productUnit->is_sale_unit || ! $product->is_sellable) {
                    throw ValidationException::withMessages([
                        'items' => 'Satuan atau produk yang dipilih tidak dapat dijual.',
                    ]);
                }

                $quantity = (float) $itemData['quantity'];
                $quantityKg = round($quantity * (float) $productUnit->kg_per_unit, 3);
                $unitPrice = (float) $itemData['unit_price'];
                $lineTotal = round($quantityKg * $unitPrice, 2);
                $unitCost = $this->stock->weightedAverageCostPerKg($product->id);
                $costTotal = round($quantityKg * $unitCost, 2);
                $subtotal += $lineTotal;

                $sale->items()->create([
                    'product_id' => $product->id,
                    'product_unit_id' => $productUnit->id,
                    'quantity' => $quantity,
                    'quantity_kg' => $quantityKg,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'unit_cost_per_kg' => $unitCost,
                    'cost_total' => $costTotal,
                ]);
            }

            $discount = (float) ($data['discount_amount'] ?? 0);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Diskon tidak boleh melebihi subtotal.',
                ]);
            }

            $total = round($subtotal - $discount, 2);
            $sale->update([
                'subtotal' => round($subtotal, 2),
                'total_amount' => $total,
            ]);

            $initialPayment = (float) ($data['initial_payment'] ?? 0);
            if ($initialPayment > $total) {
                throw ValidationException::withMessages([
                    'initial_payment' => 'Pembayaran awal tidak boleh melebihi total penjualan.',
                ]);
            }

            if ($data['payment_type'] === 'tempo' && $initialPayment >= $total) {
                throw ValidationException::withMessages([
                    'payment_type' => 'Pembayaran tempo tidak boleh sudah lunas sejak awal.',
                ]);
            }

            if ($data['action'] === 'post') {
                $this->post($sale, $initialPayment, $user);
            }

            return $sale->fresh(['customer', 'items.product', 'payments.cashTransaction']);
        });
    }

    public function post(Sale $sale, float $paymentAmount, User $user): void
    {
        if ($sale->status !== 'draft') {
            throw ValidationException::withMessages([
                'sale' => 'Penjualan hanya dapat diposting dari status draft.',
            ]);
        }

        foreach ($sale->items as $item) {
            $available = $this->stock->balanceKg($item->product_id);
            if ($available + 0.0001 < (float) $item->quantity_kg) {
                throw ValidationException::withMessages([
                    'items' => "Stok {$item->product->name} tidak cukup. Tersedia {$available} kg.",
                ]);
            }
        }

        foreach ($sale->items as $item) {
            $this->stock->add(
                productId: $item->product_id,
                quantityKg: -(float) $item->quantity_kg,
                unitCostPerKg: (float) $item->unit_cost_per_kg,
                movementType: 'sale_out',
                sourceType: Sale::class,
                sourceId: $sale->id,
                notes: "Penjualan {$sale->invoice_number}",
                user: $user,
            );
        }

        $sale->update(['status' => 'posted']);

        if ($paymentAmount > 0) {
            $this->recordPayment($sale, $paymentAmount, $user);
        }
    }

    public function recordPayment(Sale $sale, float $amount, User $user): void
    {
        if ($sale->status !== 'posted') {
            throw ValidationException::withMessages([
                'sale' => 'Pembayaran hanya dapat dicatat setelah invoice diposting.',
            ]);
        }

        $paid = $sale->paidAmount();
        if ($amount <= 0 || $paid + $amount > (float) $sale->total_amount) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran tidak valid atau melebihi sisa piutang.',
            ]);
        }

        $cash = CashTransaction::create([
            'direction' => 'in',
            'category' => 'Penjualan beras',
            'amount' => $amount,
            'payment_method' => 'tunai',
            'reference_number' => $sale->invoice_number,
            'occurred_at' => now(),
            'description' => "Pembayaran penjualan {$sale->invoice_number}",
            'recorded_by' => $user->id,
        ]);

        SalePayment::create([
            'sale_id' => $sale->id,
            'cash_transaction_id' => $cash->id,
            'recorded_by' => $user->id,
        ]);
    }

    private function nextNumber(): string
    {
        $date = now()->format('Ymd');
        $count = Sale::whereDate('created_at', now()->toDateString())->count() + 1;

        return 'INV-'.$date.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
