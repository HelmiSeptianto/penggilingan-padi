<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::with('units.unit')->latest()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', ['units' => Unit::orderBy('name')->get()]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->safe()->merge([
            'is_sellable' => $request->boolean('is_sellable'),
            'is_public' => $request->boolean('is_public'),
            'is_active' => $request->boolean('is_active'),
        ])->toArray());

        $this->syncUnits($product, $request->input('units', []));

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product->load('units'),
            'units' => Unit::orderBy('name')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->safe()->merge([
            'is_sellable' => $request->boolean('is_sellable'),
            'is_public' => $request->boolean('is_public'),
            'is_active' => $request->boolean('is_active'),
        ])->toArray());

        $this->syncUnits($product, $request->input('units', []));

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    private function syncUnits(Product $product, array $units): void
    {
        $product->units()->delete();

        foreach ($units as $unitId => $unitData) {
            if (empty($unitData['enabled'])) {
                continue;
            }

            $product->units()->create([
                'unit_id' => $unitId,
                'kg_per_unit' => $unitData['kg_per_unit'] ?? 1,
                'is_purchase_unit' => ! empty($unitData['purchase']),
                'is_sale_unit' => ! empty($unitData['sale']),
                'is_default_sale_unit' => ! empty($unitData['default_sale']),
            ]);
        }
    }
}
