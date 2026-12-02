<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductionBatchRequest;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductionBatchController extends Controller
{
    public function __construct(private readonly ProductionService $productions) {}

    public function index(): View
    {
        return view('productions.index', [
            'batches' => ProductionBatch::latest('produced_at')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('productions.form', [
            'inputProducts' => Product::where('category', 'gabah')->where('is_active', true)->orderBy('name')->get(),
            'outputProducts' => Product::whereIn('category', ['beras', 'menir', 'dedak', 'sekam'])->where('is_active', true)->orderBy('category')->get(),
        ]);
    }

    public function store(ProductionBatchRequest $request): RedirectResponse
    {
        $batch = $this->productions->create($request->validated(), $request->user());

        $message = $batch->status === 'posted'
            ? 'Batch giling berhasil diposting; stok gabah dan hasil giling diperbarui.'
            : 'Batch giling disimpan sebagai draft.';

        return redirect()->route('productions.show', $batch)->with('success', $message);
    }

    public function show(ProductionBatch $batch): View
    {
        $batch->load(['inputs.product', 'outputs.product', 'costs']);

        return view('productions.show', compact('batch'));
    }
}
