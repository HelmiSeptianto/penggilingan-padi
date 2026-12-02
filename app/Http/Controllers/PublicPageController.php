<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebOrderRequest;
use App\Models\Product;
use App\Models\WebOrder;
use App\Services\WebOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function __construct(private readonly WebOrderService $orders) {}

    public function home(): View
    {
        $products = Product::with('units.unit')
            ->where('category', 'beras')
            ->where('is_public', true)
            ->where('is_sellable', true)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('public.home', [
            'products' => $products,
            'phone' => '6288227660656',
            'address' => 'Klokah Kunduran Blora',
            'mapsUrl' => null,
        ]);
    }

    public function catalog(): View
    {
        $products = Product::with('units.unit')
            ->where('category', 'beras')
            ->where('is_public', true)
            ->where('is_sellable', true)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('public.catalog', [
            'products' => $products,
            'phone' => '6288227660656',
        ]);
    }

    public function orderCreate(Request $request): View
    {
        $products = Product::with('units.unit')
            ->where('category', 'beras')
            ->where('is_public', true)
            ->where('is_sellable', true)
            ->where('is_active', true)
            ->get();

        $selectedProduct = $products->firstWhere('id', $request->integer('product'));
        $selectedProductUnitId = $selectedProduct?->units
            ->first(fn ($unit) => $unit->is_sale_unit && $unit->is_default_sale_unit)?->id
            ?? $selectedProduct?->units->first(fn ($unit) => $unit->is_sale_unit)?->id;

        return view('public.order', compact('products', 'selectedProductUnitId'));
    }

    public function orderStore(WebOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->validated());
        $url = URL::temporarySignedRoute(
            'public.order.success',
            now()->addDay(),
            ['order' => $order],
        );

        return redirect()->to($url)
            ->with('success', 'Pesanan berhasil dikirim dan menunggu konfirmasi.');
    }

    public function orderSuccess(WebOrder $order): View
    {
        $order->load(['items.product', 'items.productUnit.unit']);

        return view('public.order-success', compact('order'));
    }

    public function orderTracking(): View
    {
        return view('public.order-tracking', [
            'order' => null,
            'searched' => false,
        ]);
    }

    public function trackOrder(Request $request): View
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $order = WebOrder::with(['items.product', 'items.productUnit.unit'])
            ->where('order_number', $validated['order_number'])
            ->first();

        $submittedPhone = preg_replace('/\D+/', '', $validated['phone']);
        $storedPhone = $order ? preg_replace('/\D+/', '', $order->phone) : null;

        if (! $order || $submittedPhone === '' || $submittedPhone !== $storedPhone) {
            return view('public.order-tracking', [
                'order' => null,
                'searched' => true,
            ]);
        }

        return view('public.order-tracking', [
            'order' => $order,
            'searched' => true,
        ]);
    }

    public function help(): View
    {
        return view('public.help', [
            'phone' => '6288227660656',
        ]);
    }
}
