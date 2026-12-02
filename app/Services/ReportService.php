<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;

class ReportService
{
    public function __construct(private readonly StockMovementService $stock) {}

    public function purchaseReport(?string $from, ?string $to): array
    {
        $query = Purchase::query()
            ->where('status', 'posted')
            ->with(['supplier', 'items.product']);

        $this->applyDateRange($query, 'purchased_at', $from, $to);

        $rows = $query->latest('purchased_at')->get();

        return [
            'rows' => $rows,
            'total_kg' => (float) $rows->sum(fn (Purchase $purchase) => $purchase->items->sum('quantity_kg')),
            'total_amount' => (float) $rows->sum('total_amount'),
        ];
    }

    public function salesReport(?string $from, ?string $to): array
    {
        $query = Sale::query()
            ->where('status', 'posted')
            ->with(['customer', 'items.product']);

        $this->applyDateRange($query, 'sold_at', $from, $to);

        $rows = $query->latest('sold_at')->get();
        $revenue = (float) $rows->sum('total_amount');
        $hpp = (float) $rows->sum(fn (Sale $sale) => $sale->items->sum('cost_total'));

        return [
            'rows' => $rows,
            'total_kg' => (float) $rows->sum(fn (Sale $sale) => $sale->items->sum('quantity_kg')),
            'revenue' => $revenue,
            'hpp' => $hpp,
            'gross_profit' => round($revenue - $hpp, 2),
        ];
    }

    public function stockReport(): array
    {
        return Product::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(function (Product $product): array {
                $balanceKg = $this->stock->balanceKg($product->id);
                $averageCost = $this->stock->weightedAverageCostPerKg($product->id);

                return [
                    'product' => $product,
                    'balance_kg' => $balanceKg,
                    'average_cost_per_kg' => $averageCost,
                    'stock_value' => round($balanceKg * $averageCost, 2),
                ];
            })
            ->all();
    }

    public function hppRows(?string $from, ?string $to): array
    {
        $query = SaleItem::query()
            ->with(['sale', 'product'])
            ->whereHas('sale', function ($saleQuery) use ($from, $to): void {
                $saleQuery->where('status', 'posted');
                $this->applyDateRange($saleQuery, 'sold_at', $from, $to);
            });

        return $query->get()
            ->groupBy('product_id')
            ->map(function ($items, $productId): array {
                $totalKg = (float) $items->sum('quantity_kg');
                $totalCost = (float) $items->sum('cost_total');

                return [
                    'product' => $items->first()->product,
                    'quantity_kg' => $totalKg,
                    'weighted_hpp_per_kg' => $totalKg > 0 ? round($totalCost / $totalKg, 2) : 0,
                    'cost_total' => $totalCost,
                ];
            })
            ->values()
            ->all();
    }

    private function applyDateRange($query, string $column, ?string $from, ?string $to): void
    {
        if ($from) {
            $query->whereDate($column, '>=', Carbon::createFromFormat('Y-m-d', $from)->startOfDay());
        }

        if ($to) {
            $query->whereDate($column, '<=', Carbon::createFromFormat('Y-m-d', $to)->endOfDay());
        }
    }
}
