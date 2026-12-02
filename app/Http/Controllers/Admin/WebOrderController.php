<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WebOrderController extends Controller
{
    public function index(): View
    {
        return view('admin.web-orders.index', [
            'orders' => WebOrder::with('items.product')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function show(WebOrder $webOrder): View
    {
        $webOrder->load(['items.product', 'items.productUnit.unit']);

        return view('admin.web-orders.show', compact('webOrder'));
    }

    public function updateStatus(WebOrder $webOrder): RedirectResponse
    {
        $validated = request()->validate([
            'status' => ['required', 'in:pending,approved,rejected,cancelled,converted'],
        ]);

        $webOrder->update(['status' => $validated['status']]);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }
}
