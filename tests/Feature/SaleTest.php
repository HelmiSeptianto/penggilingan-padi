<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use App\Services\SaleService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => 'kasir'],
            ['name' => 'Kasir'],
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function saleData(array $overrides = []): array
    {
        $customer = Customer::create(['name' => 'Pelanggan A', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);
        $product = Product::create([
            'name' => 'Beras Premium',
            'category' => 'beras',
            'is_sellable' => true,
            'is_active' => true,
        ]);
        $productUnit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'kg_per_unit' => 1,
            'is_purchase_unit' => false,
            'is_sale_unit' => true,
            'is_default_sale_unit' => true,
        ]);

        app(StockMovementService::class)->add(
            productId: $product->id,
            quantityKg: 100,
            unitCostPerKg: 8000,
            movementType: 'production_in',
            sourceType: null,
            sourceId: null,
            notes: 'Stok uji penjualan',
            user: $this->kasir(),
        );

        return array_replace_recursive([
            'customer_id' => $customer->id,
            'sold_at' => now()->format('Y-m-d\TH:i'),
            'payment_type' => 'tunai',
            'initial_payment' => 100000,
            'discount_amount' => 0,
            'action' => 'post',
            'items' => [[
                'product_unit_id' => $productUnit->id,
                'quantity' => 10,
                'unit_price' => 10000,
            ]],
        ], $overrides);
    }

    public function test_draft_does_not_reduce_stock(): void
    {
        $kasir = $this->kasir();
        $data = $this->saleData(['action' => 'draft']);

        $this->actingAs($kasir)
            ->post('/penjualan', $data)
            ->assertRedirect();

        $this->assertDatabaseHas('sales', ['status' => 'draft']);
        $this->assertSame(100.0, app(StockMovementService::class)->balanceKg(Product::first()->id));
    }

    public function test_posted_sale_reduces_stock_and_records_hpp_snapshot(): void
    {
        $kasir = $this->kasir();
        $data = $this->saleData();

        $this->actingAs($kasir)
            ->post('/penjualan', $data)
            ->assertRedirect();

        $this->assertDatabaseHas('sales', [
            'status' => 'posted',
            'subtotal' => 100000,
            'total_amount' => 100000,
        ]);
        $this->assertDatabaseHas('sale_items', [
            'quantity_kg' => 10,
            'unit_cost_per_kg' => 8000,
            'cost_total' => 80000,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => 'sale_out',
            'quantity_kg' => -10,
            'unit_cost_per_kg' => 8000,
        ]);
    }

    public function test_tempo_sale_creates_receivable_and_initial_cash_in(): void
    {
        $kasir = $this->kasir();
        $data = $this->saleData([
            'payment_type' => 'tempo',
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'initial_payment' => 40000,
        ]);

        $this->actingAs($kasir)
            ->post('/penjualan', $data)
            ->assertRedirect();

        $sale = Sale::first();
        $this->assertSame(now()->addDays(7)->format('Y-m-d'), $sale->due_date->format('Y-m-d'));
        $this->assertDatabaseHas('cash_transactions', [
            'direction' => 'in',
            'category' => 'Penjualan beras',
            'amount' => 40000,
        ]);
        $this->assertDatabaseCount('sale_payments', 1);
    }

    public function test_post_is_rejected_when_stock_is_not_enough(): void
    {
        $kasir = $this->kasir();
        $data = $this->saleData();
        $data['items'] = [[
            'product_unit_id' => $data['items'][0]['product_unit_id'],
            'quantity' => 101,
            'unit_price' => 10000,
        ]];

        $this->expectException(ValidationException::class);

        app(SaleService::class)->create($data, $kasir);
    }

    public function test_payment_cannot_exceed_receivable(): void
    {
        $kasir = $this->kasir();
        $data = $this->saleData([
            'payment_type' => 'tempo',
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'initial_payment' => 40000,
        ]);

        $this->actingAs($kasir)->post('/penjualan', $data);
        $sale = Sale::first();

        $this->actingAs($kasir)
            ->post("/penjualan/{$sale->id}/payments", ['amount' => 60001])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('sale_payments', 1);
    }

    public function test_operator_cannot_open_sales_module(): void
    {
        $role = Role::create(['name' => 'Operator', 'slug' => 'operator']);
        $operator = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($operator)
            ->get('/penjualan')
            ->assertForbidden();
    }
}
