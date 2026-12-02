<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Supplier;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceTest extends TestCase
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

    public function test_kasir_can_record_and_read_cash_transaction(): void
    {
        $kasir = $this->userWithRole('kasir');

        $this->actingAs($kasir)
            ->post('/keuangan/kas', [
                'direction' => 'out',
                'category' => 'Operasional',
                'amount' => 125000,
                'payment_method' => 'tunai',
                'occurred_at' => now()->format('Y-m-d\TH:i'),
                'description' => 'Pembelian perlengkapan kantor',
            ])
            ->assertRedirect('/keuangan');

        $this->assertDatabaseHas('cash_transactions', [
            'direction' => 'out',
            'category' => 'Operasional',
            'amount' => 125000,
        ]);

        $this->actingAs($kasir)
            ->get('/keuangan')
            ->assertOk();
    }

    public function test_operator_cannot_open_finance_module(): void
    {
        $operator = $this->userWithRole('operator');

        $this->actingAs($operator)
            ->get('/keuangan')
            ->assertForbidden();
    }

    public function test_cash_balance_is_total_in_minus_total_out(): void
    {
        $user = $this->userWithRole('kasir');

        CashTransaction::create([
            'direction' => 'in',
            'category' => 'Penjualan',
            'amount' => 500000,
            'payment_method' => 'tunai',
            'occurred_at' => now(),
            'recorded_by' => $user->id,
        ]);
        CashTransaction::create([
            'direction' => 'out',
            'category' => 'Operasional',
            'amount' => 125000,
            'payment_method' => 'tunai',
            'occurred_at' => now(),
            'recorded_by' => $user->id,
        ]);

        $this->assertSame(375000.0, app(FinanceService::class)->cashBalance());
    }

    public function test_payable_and_receivable_are_remaining_invoice_amounts(): void
    {
        $user = $this->userWithRole('kasir');
        $supplier = Supplier::create(['name' => 'Supplier A', 'is_active' => true]);
        $customer = Customer::create(['name' => 'Pelanggan A', 'is_active' => true]);

        $purchase = Purchase::create([
            'purchase_number' => 'PB-TEST',
            'supplier_id' => $supplier->id,
            'purchased_at' => now(),
            'status' => 'posted',
            'total_amount' => 1000000,
            'created_by' => $user->id,
        ]);

        $purchaseCash = CashTransaction::create([
            'direction' => 'out',
            'category' => 'Pembelian gabah',
            'amount' => 400000,
            'payment_method' => 'tunai',
            'occurred_at' => now(),
            'recorded_by' => $user->id,
        ]);
        PurchasePayment::create([
            'purchase_id' => $purchase->id,
            'cash_transaction_id' => $purchaseCash->id,
            'recorded_by' => $user->id,
        ]);

        $sale = Sale::create([
            'invoice_number' => 'INV-TEST',
            'customer_id' => $customer->id,
            'sold_at' => now(),
            'status' => 'posted',
            'subtotal' => 750000,
            'discount_amount' => 0,
            'total_amount' => 750000,
            'created_by' => $user->id,
        ]);

        $saleCash = CashTransaction::create([
            'direction' => 'in',
            'category' => 'Penjualan beras',
            'amount' => 250000,
            'payment_method' => 'tunai',
            'occurred_at' => now(),
            'recorded_by' => $user->id,
        ]);
        SalePayment::create([
            'sale_id' => $sale->id,
            'cash_transaction_id' => $saleCash->id,
            'recorded_by' => $user->id,
        ]);

        $finance = app(FinanceService::class);
        $this->assertSame(600000.0, $finance->accountsPayable());
        $this->assertSame(500000.0, $finance->accountsReceivable());
    }

    public function test_invalid_cash_direction_is_rejected(): void
    {
        $kasir = $this->userWithRole('kasir');

        $this->actingAs($kasir)
            ->post('/keuangan/kas', [
                'direction' => 'unknown',
                'category' => 'Operasional',
                'amount' => 10000,
                'payment_method' => 'tunai',
                'occurred_at' => now()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('direction');

        $this->assertDatabaseCount('cash_transactions', 0);
    }
}
