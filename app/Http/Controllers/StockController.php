<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockAdjustmentRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(private readonly StockMovementService $stock) {}

    public function index(Request $request): View
    {
        $products = Product::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(function (Product $product): Product {
                $product->setAttribute('balance_kg', $this->stock->balanceKg($product->id));
                $product->setAttribute('average_cost_per_kg', $this->stock->weightedAverageCostPerKg($product->id));

                return $product;
            });

        $movements = StockMovement::with(['product', 'recorder'])
            ->when($request->integer('product_id'), fn ($query, $productId) => $query->where('product_id', $productId))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('stocks.index', [
            'products' => $products,
            'movements' => $movements,
            'filterProductId' => $request->integer('product_id') ?: null,
        ]);
    }

    public function storeAdjustment(StockAdjustmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $productId = (int) $data['product_id'];

        if ($data['action'] === 'in') {
            $quantityKg = (float) $data['quantity_kg'];
            $costPerKg = (float) ($data['unit_cost_per_kg'] ?? 0);
            $movementType = 'adjustment_in';
        } else {
            $quantityKg = -(float) $data['quantity_kg'];
            $costPerKg = $this->stock->weightedAverageCostPerKg($productId);
            $movementType = 'adjustment_out';
        }

        $this->stock->add(
            productId: $productId,
            quantityKg: $quantityKg,
            unitCostPerKg: $costPerKg,
            movementType: $movementType,
            sourceType: null,
            sourceId: null,
            notes: $data['notes'],
            user: $request->user(),
        );

        return back()->with('success', 'Adjustment stok berhasil dicatat.');
    }
}
