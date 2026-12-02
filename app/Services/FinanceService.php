<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function recordGeneralTransaction(array $data, User $user): CashTransaction
    {
        return DB::transaction(fn (): CashTransaction => CashTransaction::create([
            'direction' => $data['direction'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'reference_number' => $data['reference_number'] ?? null,
            'occurred_at' => $data['occurred_at'],
            'description' => $data['description'] ?? null,
            'recorded_by' => $user->id,
        ]));
    }

    public function cashBalance(): float
    {
        $in = (float) CashTransaction::where('direction', 'in')->sum('amount');
        $out = (float) CashTransaction::where('direction', 'out')->sum('amount');

        return round($in - $out, 2);
    }

    public function accountsPayable(): float
    {
        $total = 0.0;

        Purchase::where('status', 'posted')
            ->with(['payments.cashTransaction'])
            ->get()
            ->each(function (Purchase $purchase) use (&$total): void {
                $paid = $purchase->paidAmount();
                $total += max((float) $purchase->total_amount - $paid, 0);
            });

        return round($total, 2);
    }

    public function accountsReceivable(): float
    {
        $total = 0.0;

        Sale::where('status', 'posted')
            ->with(['payments.cashTransaction'])
            ->get()
            ->each(function (Sale $sale) use (&$total): void {
                $total += $sale->remainingAmount();
            });

        return round($total, 2);
    }

    public function payableRows()
    {
        return Purchase::where('status', 'posted')
            ->with(['supplier', 'payments.cashTransaction'])
            ->latest('purchased_at')
            ->get()
            ->map(function (Purchase $purchase): array {
                $paid = $purchase->paidAmount();

                return [
                    'id' => $purchase->id,
                    'number' => $purchase->purchase_number,
                    'party' => $purchase->supplier->name,
                    'date' => $purchase->purchased_at,
                    'total' => (float) $purchase->total_amount,
                    'paid' => $paid,
                    'remaining' => max((float) $purchase->total_amount - $paid, 0),
                ];
            });
    }

    public function receivableRows()
    {
        return Sale::where('status', 'posted')
            ->with(['customer', 'payments.cashTransaction'])
            ->latest('sold_at')
            ->get()
            ->map(function (Sale $sale): array {
                return [
                    'id' => $sale->id,
                    'number' => $sale->invoice_number,
                    'party' => $sale->customer?->name ?? 'Pelanggan umum',
                    'date' => $sale->sold_at,
                    'due_date' => $sale->due_date,
                    'total' => (float) $sale->total_amount,
                    'paid' => $sale->paidAmount(),
                    'remaining' => $sale->remainingAmount(),
                ];
            });
    }
}
