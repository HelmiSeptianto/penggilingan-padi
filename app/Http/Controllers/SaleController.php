<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly SaleService $sales) {}

    public function index(): View
    {
        return view('sales.index', [
            'sales' => Sale::with('customer')->latest('sold_at')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('sales.form', [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::with('units.unit')
                ->where('is_sellable', true)
                ->where('is_active', true)
                ->get(),
        ]);
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        $sale = $this->sales->create($request->validated(), $request->user());

        $message = $sale->status === 'posted'
            ? 'Invoice penjualan berhasil diposting dan stok diperbarui.'
            : 'Invoice penjualan disimpan sebagai draft.';

        return redirect()->route('sales.show', $sale)->with('success', $message);
    }

    public function show(Sale $sale): View
    {
        $sale->load([
            'customer',
            'items.product',
            'items.productUnit.unit',
            'payments.cashTransaction',
        ]);

        return view('sales.show', compact('sale'));
    }

    public function storePayment(Sale $sale): RedirectResponse
    {
        $validated = request()->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $this->sales->recordPayment($sale, (float) $validated['amount'], request()->user());

        return back()->with('success', 'Pembayaran piutang berhasil dicatat.');
    }
}
