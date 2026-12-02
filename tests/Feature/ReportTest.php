<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => ucfirst($slug)],
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_sales_report_calculates_revenue_hpp_and_gross_profit(): void
    {
        $admin = $this->userWithRole('admin');
        $customer = Customer::create(['name' => 'Pelanggan Laporan', 'is_active' => true]);

        $sale = Sale::create([
            'invoice_number' => 'INV-LAPORAN',
            'customer_id' => $customer->id,
            'sold_at' => now(),
            'status' => 'posted',
            'subtotal' => 150000,
            'discount_amount' => 0,
            'total_amount' => 150000,
            'created_by' => $admin->id,
        ]);

        $product = Product::create([
            'name' => 'Beras Laporan',
            'category' => 'beras',
            'is_sellable' => true,
            'is_active' => true,
        ]);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);
        $productUnit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'kg_per_unit' => 1,
            'is_sale_unit' => true,
        ]);

        $sale->items()->create([
            'product_id' => $product->id,
            'product_unit_id' => $productUnit->id,
            'quantity' => 10,
            'quantity_kg' => 10,
            'unit_price' => 15000,
            'line_total' => 150000,
            'unit_cost_per_kg' => 10000,
            'cost_total' => 100000,
        ]);

        $report = app(ReportService::class)->salesReport(
            now()->format('Y-m-d'),
            now()->format('Y-m-d'),
        );

        $this->assertSame(150000.0, $report['revenue']);
        $this->assertSame(100000.0, $report['hpp']);
        $this->assertSame(50000.0, $report['gross_profit']);
    }

    public function test_report_routes_allow_only_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $kasir = $this->userWithRole('kasir');

        $this->actingAs($kasir)
            ->get('/laporan')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/laporan')
            ->assertOk();
    }

    public function test_print_and_csv_exports_are_available_to_admin(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get('/laporan/cetak?type=stok')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/laporan/export?type=stok')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition');
    }

    public function test_hpp_report_groups_sold_cost_by_product(): void
    {
        $admin = $this->userWithRole('admin');
        $customer = Customer::create(['name' => 'Pelanggan HPP', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Beras HPP',
            'category' => 'beras',
            'is_sellable' => true,
            'is_active' => true,
        ]);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg-hpp']);
        $productUnit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'kg_per_unit' => 1,
            'is_sale_unit' => true,
        ]);

        $sale = Sale::create([
            'invoice_number' => 'INV-HPP',
            'customer_id' => $customer->id,
            'sold_at' => now(),
            'status' => 'posted',
            'subtotal' => 300000,
            'discount_amount' => 0,
            'total_amount' => 300000,
            'created_by' => $admin->id,
        ]);

        $sale->items()->create([
            'product_id' => $product->id,
            'product_unit_id' => $productUnit->id,
            'quantity' => 20,
            'quantity_kg' => 20,
            'unit_price' => 15000,
            'line_total' => 300000,
            'unit_cost_per_kg' => 10000,
            'cost_total' => 200000,
        ]);

        $rows = app(ReportService::class)->hppRows(
            now()->format('Y-m-d'),
            now()->format('Y-m-d'),
        );

        $this->assertCount(1, $rows);
        $this->assertSame(10000.0, $rows[0]['weighted_hpp_per_kg']);
    }
}
