<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::create([
            'name' => ucfirst($slug),
            'slug' => $slug,
        ]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_operator_can_create_unit(): void
    {
        $operator = $this->userWithRole('operator');

        $this->actingAs($operator)
            ->post('/administrasi/units', [
                'name' => 'Karung 50 kg',
                'symbol' => 'krg50',
            ])
            ->assertRedirect('/administrasi/units');

        $this->assertDatabaseHas('units', [
            'name' => 'Karung 50 kg',
            'symbol' => 'krg50',
        ]);
    }

    public function test_kasir_cannot_access_master_data(): void
    {
        $kasir = $this->userWithRole('kasir');

        $this->actingAs($kasir)
            ->get('/administrasi/units')
            ->assertForbidden();
    }

    public function test_admin_master_data_create_forms_render(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['suppliers', 'customers', 'units', 'products'] as $resource) {
            $this->actingAs($admin)
                ->get("/administrasi/{$resource}/create")
                ->assertOk();
        }
    }

    public function test_unit_rejects_duplicate_symbol(): void
    {
        $admin = $this->userWithRole('admin');
        Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $this->actingAs($admin)
            ->post('/administrasi/units', [
                'name' => 'Satuan Kilogram',
                'symbol' => 'kg',
            ])
            ->assertSessionHasErrors('symbol');
    }

    public function test_admin_can_create_product_with_kg_conversion(): void
    {
        $admin = $this->userWithRole('admin');
        $kg = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $this->actingAs($admin)
            ->post('/administrasi/products', [
                'name' => 'Beras Cianjur',
                'sku' => 'BERAS-CNJ',
                'category' => 'beras',
                'default_sale_price' => 15000,
                'is_sellable' => 1,
                'is_public' => 1,
                'is_active' => 1,
                'units' => [
                    $kg->id => [
                        'enabled' => 1,
                        'kg_per_unit' => 1,
                        'sale' => 1,
                        'default_sale' => 1,
                    ],
                ],
            ])
            ->assertRedirect('/administrasi/products');

        $this->assertDatabaseHas('products', [
            'name' => 'Beras Cianjur',
            'category' => 'beras',
        ]);

        $this->assertDatabaseHas('product_units', [
            'unit_id' => $kg->id,
            'kg_per_unit' => 1,
        ]);
    }

    public function test_product_rejects_invalid_category(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post('/administrasi/products', [
                'name' => 'Produk Tidak Valid',
                'category' => 'pupuk',
            ])
            ->assertSessionHasErrors('category');
    }
}
