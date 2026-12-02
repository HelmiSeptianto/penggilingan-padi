<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\Models\WebOrder;
use Carbon\Carbon;

class DashboardService
{
    public function __construct(
        private readonly StockMovementService $stock,
        private readonly FinanceService $finance,
    ) {}

    public function forUser(User $user): array
    {
        $from = now()->subDays(29)->startOfDay();
        $to = now()->endOfDay();

        $sales = Sale::where('status', 'posted')
            ->whereBetween('sold_at', [$from, $to])
            ->with('items')
            ->get();

        $salesByDate = collect();
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $salesByDate->put($date->format('Y-m-d'), [
                'revenue' => 0,
                'hpp' => 0,
                'kg' => 0,
            ]);
        }

        foreach ($sales as $sale) {
            $key = $sale->sold_at->format('Y-m-d');
            $entry = $salesByDate->get($key, ['revenue' => 0, 'hpp' => 0, 'kg' => 0]);
            $entry['revenue'] += (float) $sale->total_amount;
            $entry['hpp'] += (float) $sale->items->sum('cost_total');
            $entry['kg'] += (float) $sale->items->sum('quantity_kg');
            $salesByDate->put($key, $entry);
        }

        $stockRows = Product::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'category' => $product->category,
                'kg' => $this->stock->balanceKg($product->id),
            ])
            ->filter(fn (array $row): bool => $row['kg'] != 0)
            ->values();

        $isAdmin = $user->hasRole('admin');
        $canViewFinance = $user->hasRole(['admin', 'kasir']);

        $result = [
            'salesLabels' => $salesByDate->keys()->map(fn (string $date): string => Carbon::parse($date)->format('d/m'))->values()->all(),
            'salesRevenue' => $salesByDate->values()->pluck('revenue')->map(fn ($value): float => round((float) $value, 2))->all(),
            'salesKg' => $salesByDate->values()->pluck('kg')->map(fn ($value): float => round((float) $value, 3))->all(),
            'stockLabels' => $stockRows->pluck('name')->all(),
            'stockKg' => $stockRows->pluck('kg')->map(fn ($value): float => round((float) $value, 3))->all(),
            'pendingOrders' => WebOrder::where('status', 'pending')->count(),
            'postedPurchases30Days' => Purchase::where('status', 'posted')->whereBetween('purchased_at', [$from, $to])->count(),
            'postedSales30Days' => $sales->count(),
        ];

        if ($isAdmin) {
            $result['profitLabels'] = $result['salesLabels'];
            $result['profitValues'] = $salesByDate->values()
                ->map(fn (array $entry): float => round((float) $entry['revenue'] - (float) $entry['hpp'], 2))
                ->all();
            $result['grossProfit30Days'] = round($sales->sum(fn (Sale $sale): float => (float) $sale->total_amount - (float) $sale->items->sum('cost_total')), 2);
        }

        if ($canViewFinance) {
            $result['accountsReceivable'] = $this->finance->accountsReceivable();
            $result['accountsPayable'] = $this->finance->accountsPayable();
            $result['cashBalance'] = $this->finance->cashBalance();
        }

        return $result;
    }
}
