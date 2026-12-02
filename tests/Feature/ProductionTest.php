<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductionService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): User
    {
        $role = Role::create(['name' => 'Operator', 'slug' => 'operator']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function addStock(Product $product, float $quantityKg, float $costPerKg, User $user): void
    {
        app(StockMovementService::class)->add(
            productId: $product->id,
            quantityKg: $quantityKg,
            unitCostPerKg: $costPerKg,
            movementType: 'purchase_in',
            sourceType: null,
            sourceId: null,
            notes: 'Data stok uji',
            user: $user,
        );
    }

    public function test_draft_batch_does_not_change_stock(): void
    {
        $operator = $this->operator();
        $gabah = Product::create(['name' => 'Gabah Kering', 'category' => 'gabah', 'is_active' => true]);
        $beras = Product::create(['name' => 'Beras Premium', 'category' => 'beras', 'is_sellable' => true, 'is_active' => true]);
        $this->addStock($gabah, 100, 6000, $operator);

        $batch = app(ProductionService::class)->create([
            'produced_at' => now(),
            'action' => 'draft',
            'inputs' => [['product_id' => $gabah->id, 'quantity_kg' => 50]],
            'outputs' => [['product_id' => $beras->id, 'quantity_kg' => 35, 'estimated_sale_price_per_kg' => 12000]],
        ], $operator);

        $this->assertSame('draft', $batch->status);
        $this->assertSame(100.0, app(StockMovementService::class)->balanceKg($gabah->id));
        $this->assertSame(0.0, app(StockMovementService::class)->balanceKg($beras->id));
    }

    public function test_posted_batch_moves_input_and_creates_outputs(): void
    {
        $operator = $this->operator();
        $gabah = Product::create(['name' => 'Gabah Kering', 'category' => 'gabah', 'is_active' => true]);
        $beras = Product::create(['name' => 'Beras Premium', 'category' => 'beras', 'is_sellable' => true, 'is_active' => true]);
        $dedak = Product::create(['name' => 'Dedak', 'category' => 'dedak', 'is_sellable' => true, 'is_active' => true]);
        $this->addStock($gabah, 100, 6000, $operator);

        $batch = app(ProductionService::class)->create([
            'produced_at' => now(),
            'action' => 'post',
            'inputs' => [['product_id' => $gabah->id, 'quantity_kg' => 50]],
            'outputs' => [
                ['product_id' => $beras->id, 'quantity_kg' => 35, 'estimated_sale_price_per_kg' => 12000],
                ['product_id' => $dedak->id, 'quantity_kg' => 10, 'estimated_sale_price_per_kg' => 3000],
            ],
            'costs' => [['category' => 'Tenaga kerja', 'amount' => 50000]],
        ], $operator);

        $this->assertSame('posted', $batch->status);
        $this->assertSame(50.0, app(StockMovementService::class)->balanceKg($gabah->id));
        $this->assertSame(35.0, app(StockMovementService::class)->balanceKg($beras->id));
        $this->assertSame(10.0, app(StockMovementService::class)->balanceKg($dedak->id));
        $this->assertSame(90.0, $batch->yieldPercent());
        $this->assertSame(5.0, $batch->shrinkKg());
        $this->assertDatabaseHas('production_batch_costs', ['category' => 'Tenaga kerja', 'amount' => 50000]);
    }

    public function test_posted_batch_is_rejected_when_gabah_stock_is_not_enough(): void
    {
        $operator = $this->operator();
        $gabah = Product::create(['name' => 'Gabah Kering', 'category' => 'gabah', 'is_active' => true]);
        $beras = Product::create(['name' => 'Beras Premium', 'category' => 'beras', 'is_sellable' => true, 'is_active' => true]);

        $this->expectException(ValidationException::class);

        app(ProductionService::class)->create([
            'produced_at' => now(),
            'action' => 'post',
            'inputs' => [['product_id' => $gabah->id, 'quantity_kg' => 50]],
            'outputs' => [['product_id' => $beras->id, 'quantity_kg' => 35, 'estimated_sale_price_per_kg' => 12000]],
        ], $operator);
    }

    public function test_output_cost_is_allocated_by_estimated_value(): void
    {
        $operator = $this->operator();
        $gabah = Product::create(['name' => 'Gabah Kering', 'category' => 'gabah', 'is_active' => true]);
        $beras = Product::create(['name' => 'Beras Premium', 'category' => 'beras', 'is_sellable' => true, 'is_active' => true]);
        $menir = Product::create(['name' => 'Menir', 'category' => 'menir', 'is_sellable' => true, 'is_active' => true]);
        $this->addStock($gabah, 100, 6000, $operator);

        $batch = app(ProductionService::class)->create([
            'produced_at' => now(),
            'action' => 'post',
            'inputs' => [['product_id' => $gabah->id, 'quantity_kg' => 50]],
            'outputs' => [
                ['product_id' => $beras->id, 'quantity_kg' => 40, 'estimated_sale_price_per_kg' => 12000],
                ['product_id' => $menir->id, 'quantity_kg' => 10, 'estimated_sale_price_per_kg' => 6000],
            ],
            'costs' => [['category' => 'Listrik', 'amount' => 50000]],
        ], $operator);

        $berasOutput = $batch->outputs()->where('product_id', $beras->id)->first();
        $menirOutput = $batch->outputs()->where('product_id', $menir->id)->first();

        $this->assertEquals(311111.11, (float) $berasOutput->allocated_cost_total);
        $this->assertEquals(38888.89, (float) $menirOutput->allocated_cost_total);
    }

    public function test_kasir_cannot_open_production_module(): void
    {
        $role = Role::create(['name' => 'Kasir', 'slug' => 'kasir']);
        $kasir = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($kasir)
            ->get('/produksi')
            ->assertForbidden();
    }
}
