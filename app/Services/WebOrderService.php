<?php

namespace App\Services;

use App\Models\ProductUnit;
use App\Models\WebOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WebOrderService
{
    public function create(array $data): WebOrder
    {
        return DB::transaction(function () use ($data): WebOrder {
            $order = WebOrder::create([
                'order_number' => $this->nextNumber(),
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'delivery_address' => $data['delivery_address'] ?? null,
                'requested_delivery_date' => $data['requested_delivery_date'] ?? null,
                'status' => 'pending',
                'total_amount' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $total = 0;

            foreach ($data['items'] as $itemData) {
                $productUnit = ProductUnit::with(['product', 'unit'])
                    ->findOrFail($itemData['product_unit_id']);
                $product = $productUnit->product;

                if (! $productUnit->is_sale_unit || ! $product->is_sellable || ! $product->is_public || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Produk yang dipilih tidak tersedia untuk pemesanan publik.',
                    ]);
                }

                $quantity = (float) $itemData['quantity'];
                $quantityKg = round($quantity * (float) $productUnit->kg_per_unit, 3);
                $unitPrice = (float) ($product->default_sale_price ?? 0);
                $lineTotal = round($quantityKg * $unitPrice, 2);
                $total += $lineTotal;

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_unit_id' => $productUnit->id,
                    'quantity' => $quantity,
                    'quantity_kg' => $quantityKg,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
            }

            $order->update(['total_amount' => round($total, 2)]);

            return $order->fresh(['items.product', 'items.productUnit.unit']);
        });
    }

    private function nextNumber(): string
    {
        $date = now()->format('Ymd');
        $count = WebOrder::whereDate('created_at', now()->toDateString())->count() + 1;

        return 'WEB-'.$date.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
