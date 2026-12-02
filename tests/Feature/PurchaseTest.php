<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): User
    {
        $role = Role::create(['name' => 'Operator', 'slug' => 'operator']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function purchaseData(array $overrides = []): array
    {
        $supplier = Supplier::create(['name' => 'Petani A', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);
        $product = Product::create([
            'name' => 'Gabah Kering',
            'category' => 'gabah',
            'is_sellable' => false,
            'is_active' => true,
        ]);
        $productUnit = $product->units()->create([
            'unit_id' => $unit->id,
            'kg_per_unit' => 1,
            'is_purchase_unit' => true,
            'is_sale_unit' => false,
            'is_default_sale_unit' => false,
        ]);

        return array_replace_recursive([
            'supplier_id' => $supplier->id,
            'purchased_at' => now()->format('Y-m-d\TH:i'),
            'initial_payment' => 0,
            'action' => 'post',
            'items' => [[
                'product_unit_id' => $productUnit->id,
                'quantity' => 100,
                'gross_weight_kg' => 100,
                'tare_weight_kg' => 2,
                'moisture_percent' => 14,
                'quality' => 'A',
                'unit_price_per_kg' => 6000,
            ]],
        ], $overrides);
    }

    public function test_draft_does_not_add_stock(): void
    {
        $operator = $this->operator();
        $data = $this->purchaseData(['action' => 'draft']);

        $this->actingAs($operator)
            ->post('/pembelian-gabah', $data)
            ->assertRedirect();

        $this->assertDatabaseHas('purchases', ['status' => 'draft']);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_posted_purchase_adds_net_weight_to_stock_and_records_debt(): void
    {
        $operator = $this->operator();
        $data = $this->purchaseData();

        $this->actingAs($operator)
            ->post('/pembelian-gabah', $data)
            ->assertRedirect();

        $this->assertDatabaseHas('purchases', [
            'status' => 'posted',
            'total_amount' => 588000,
        ]);
        $this->assertDatabaseHas('purchase_items', [
            'quantity_kg' => 98,
            'line_total' => 588000,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => 'purchase_in',
            'quantity_kg' => 98,
            'unit_cost_per_kg' => 6000,
        ]);
    }

    public function test_initial_payment_creates_cash_out_transaction(): void
    {
        $operator = $this->operator();
        $data = $this->purchaseData([
            'initial_payment' => 100000,
        ]);

        $response = $this->actingAs($operator)
            ->post('/pembelian-gabah', $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('cash_transactions', [
            'direction' => 'out',
            'category' => 'Pembelian gabah',
            'amount' => 100000,
        ]);
        $this->assertDatabaseCount('purchase_payments', 1);
    }

    public function test_payment_cannot_exceed_remaining_debt(): void
    {
        $operator = $this->operator();
        $data = $this->purchaseData();

        $this->actingAs($operator)->post('/pembelian-gabah', $data);
        $purchase = Purchase::first();

        $this->actingAs($operator)
            ->post("/pembelian-gabah/{$purchase->id}/payments", ['amount' => 588001])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('purchase_payments', 0);
    }

    public function test_kasir_cannot_open_purchase_module(): void
    {
        $role = Role::create(['name' => 'Kasir', 'slug' => 'kasir']);
        $kasir = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($kasir)
            ->get('/pembelian-gabah')
            ->assertForbidden();
    }
}
