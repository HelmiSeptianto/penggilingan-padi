<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): User
    {
        $role = Role::create(['name' => 'Operator', 'slug' => 'operator']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_balance_is_calculated_only_from_movements(): void
    {
        $operator = $this->operator();
        $product = Product::create(['name' => 'Beras Premium', 'category' => 'beras', 'is_active' => true]);
        $stock = app(StockMovementService::class);

        $stock->add($product->id, 100, 8000, 'adjustment_in', null, null, 'Saldo awal', $operator);
        $stock->add($product->id, -25, 8000, 'adjustment_out', null, null, 'Hasil stock opname', $operator);

        $this->assertSame(75.0, $stock->balanceKg($product->id));
        $this->assertSame(8000.0, $stock->weightedAverageCostPerKg($product->id));
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_adjustment_in_can_be_posted_through_request(): void
    {
        $operator = $this->operator();
        $product = Product::create(['name' => 'Dedak', 'category' => 'dedak', 'is_active' => true]);

        $this->actingAs($operator)
            ->post('/stok/adjustments', [
                'product_id' => $product->id,
                'action' => 'in',
                'quantity_kg' => 12.5,
                'unit_cost_per_kg' => 2000,
                'notes' => 'Penambahan koreksi stock opname',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'movement_type' => 'adjustment_in',
            'quantity_kg' => 12.5,
            'unit_cost_per_kg' => 2000,
        ]);
    }

    public function test_adjustment_out_rejects_negative_balance(): void
    {
        $operator = $this->operator();
        $product = Product::create(['name' => 'Menir', 'category' => 'menir', 'is_active' => true]);

        $this->expectException(ValidationException::class);

        app(StockMovementService::class)->add(
            productId: $product->id,
            quantityKg: -5,
            unitCostPerKg: 0,
            movementType: 'adjustment_out',
            sourceType: null,
            sourceId: null,
            notes: 'Koreksi stok',
            user: $operator,
        );
    }

    public function test_adjustment_out_uses_average_cost(): void
    {
        $operator = $this->operator();
        $stock = app(StockMovementService::class);
        $product = Product::create(['name' => 'Beras', 'category' => 'beras', 'is_active' => true]);

        $stock->add($product->id, 50, 8000, 'purchase_in', null, null, 'Masuk', $operator);
        $stock->add($product->id, 50, 10000, 'purchase_in', null, null, 'Masuk', $operator);

        $stock->add($product->id, -10, $stock->weightedAverageCostPerKg($product->id), 'adjustment_out', null, null, 'Opname', $operator);

        $this->assertSame(90.0, $stock->balanceKg($product->id));
        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => 'adjustment_out',
            'quantity_kg' => -10,
            'unit_cost_per_kg' => 9000,
        ]);
    }

    public function test_kasir_cannot_open_stock_module(): void
    {
        $role = Role::create(['name' => 'Kasir', 'slug' => 'kasir']);
        $kasir = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($kasir)
            ->get('/stok')
            ->assertForbidden();
    }
}
