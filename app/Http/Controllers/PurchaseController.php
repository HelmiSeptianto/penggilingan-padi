<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(private readonly PurchaseService $purchases) {}

    public function index(): View
    {
        return view('purchases.index', [
            'purchases' => Purchase::with('supplier')
                ->latest('purchased_at')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('purchases.form', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::with('units.unit')
                ->where('category', 'gabah')
                ->where('is_active', true)
                ->get(),
        ]);
    }

    public function store(PurchaseRequest $request): RedirectResponse
    {
        $purchase = $this->purchases->create($request->validated(), $request->user());

        $message = $purchase->status === 'posted'
            ? 'Pembelian gabah berhasil diposting dan stok diperbarui.'
            : 'Pembelian gabah disimpan sebagai draft.';

        return redirect()->route('purchases.show', $purchase)->with('success', $message);
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load([
            'supplier',
            'items.product',
            'items.productUnit.unit',
            'payments.cashTransaction',
        ]);

        return view('purchases.show', compact('purchase'));
    }

    public function storePayment(Purchase $purchase): RedirectResponse
    {
        $validated = request()->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $this->purchases->recordPayment(
            $purchase,
            (float) $validated['amount'],
            request()->user(),
        );

        return back()->with('success', 'Pembayaran pembelian berhasil dicatat.');
    }
}
