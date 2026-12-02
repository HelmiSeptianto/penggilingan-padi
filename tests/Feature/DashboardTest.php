<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_admin_dashboard_contains_profit_and_finance_data(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Laba kotor 30 hari')
            ->assertSee('Saldo kas');

        $data = app(DashboardService::class)->forUser($admin);

        $this->assertArrayHasKey('grossProfit30Days', $data);
        $this->assertArrayHasKey('profitLabels', $data);
        $this->assertCount(30, $data['salesLabels']);
    }

    public function test_kasir_dashboard_has_finance_but_not_profit(): void
    {
        $kasir = $this->userWithRole('kasir');

        $this->actingAs($kasir)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Laba kotor 30 hari')
            ->assertSee('Saldo kas');

        $data = app(DashboardService::class)->forUser($kasir);
        $this->assertArrayNotHasKey('grossProfit30Days', $data);
        $this->assertArrayNotHasKey('profitLabels', $data);
        $this->assertArrayHasKey('accountsReceivable', $data);
    }

    public function test_operator_dashboard_does_not_receive_finance_or_profit(): void
    {
        $operator = $this->userWithRole('operator');

        $this->actingAs($operator)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Saldo kas')
            ->assertDontSee('id="profitChart"', false);

        $data = app(DashboardService::class)->forUser($operator);
        $this->assertArrayNotHasKey('cashBalance', $data);
        $this->assertArrayNotHasKey('accountsReceivable', $data);
        $this->assertArrayNotHasKey('grossProfit30Days', $data);
    }

    public function test_sales_chart_sums_posted_sale_revenue_in_last_30_days(): void
    {
        $admin = $this->userWithRole('admin');
        $customer = Customer::create(['name' => 'Pelanggan Grafik', 'is_active' => true]);

        Sale::create([
            'invoice_number' => 'INV-GRAFIK',
            'customer_id' => $customer->id,
            'sold_at' => now(),
            'status' => 'posted',
            'subtotal' => 250000,
            'discount_amount' => 0,
            'total_amount' => 250000,
            'created_by' => $admin->id,
        ]);

        $data = app(DashboardService::class)->forUser($admin);

        $this->assertSame(250000.0, max($data['salesRevenue']));
    }
}
