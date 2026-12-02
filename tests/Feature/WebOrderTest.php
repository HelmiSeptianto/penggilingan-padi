<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\WebOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WebOrderTest extends TestCase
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

    private function publicProduct(): array
    {
        $product = Product::create([
            'name' => 'Beras Publik',
            'category' => 'beras',
            'default_sale_price' => 15000,
            'is_sellable' => true,
            'is_public' => true,
            'is_active' => true,
        ]);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg-public']);
        $productUnit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'kg_per_unit' => 1,
            'is_sale_unit' => true,
            'is_default_sale_unit' => true,
        ]);

        return [$product, $productUnit];
    }

    public function test_public_catalog_contains_only_public_rice(): void
    {
        [$publicProduct] = $this->publicProduct();
        Product::create([
            'name' => 'Beras Rahasia',
            'category' => 'beras',
            'default_sale_price' => 12000,
            'is_sellable' => true,
            'is_public' => false,
            'is_active' => true,
        ]);

        $response = $this->get('/katalog');

        $response->assertOk();
        $response->assertSee($publicProduct->name);
        $response->assertDontSee('Beras Rahasia');
    }

    public function test_catalog_product_link_prefills_its_default_sale_unit(): void
    {
        [$product, $productUnit] = $this->publicProduct();

        $this->get('/pesan?product='.$product->id)
            ->assertOk()
            ->assertSee('value="'.$productUnit->id.'"', false)
            ->assertSee('selected', false);
    }

    public function test_web_order_is_saved_as_pending_without_stock_change(): void
    {
        [, $productUnit] = $this->publicProduct();

        $order = app(WebOrderService::class)->create([
            'customer_name' => 'Pembeli Website',
            'phone' => '628123456789',
            'email' => null,
            'delivery_address' => 'Alamat uji',
            'requested_delivery_date' => now()->addDay()->format('Y-m-d'),
            'items' => [[
                'product_unit_id' => $productUnit->id,
                'quantity' => 5,
            ]],
        ]);

        $this->assertSame('pending', $order->status);
        $this->assertSame(75000.0, (float) $order->total_amount);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_customer_can_track_order_with_matching_phone_number(): void
    {
        [, $productUnit] = $this->publicProduct();
        $order = app(WebOrderService::class)->create([
            'customer_name' => 'Pembeli Website',
            'phone' => '628123456789',
            'items' => [['product_unit_id' => $productUnit->id, 'quantity' => 2]],
        ]);

        $this->get('/lacak-pesanan')->assertOk()->assertSee('Lacak Pesanan');
        $this->post('/lacak-pesanan', [
            'order_number' => $order->order_number,
            'phone' => '+62 812-3456-789',
        ])
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Menunggu konfirmasi')
            ->assertSee('Beras Publik')
            ->assertDontSee('628123456789');
    }

    public function test_order_tracking_does_not_reveal_orders_when_phone_does_not_match(): void
    {
        [, $productUnit] = $this->publicProduct();
        $order = app(WebOrderService::class)->create([
            'customer_name' => 'Pembeli Website',
            'phone' => '628123456789',
            'items' => [['product_unit_id' => $productUnit->id, 'quantity' => 2]],
        ]);

        $this->post('/lacak-pesanan', [
            'order_number' => $order->order_number,
            'phone' => '628999999999',
        ])
            ->assertOk()
            ->assertSee('Pesanan tidak ditemukan atau data yang dimasukkan tidak cocok')
            ->assertDontSee($order->order_number)
            ->assertDontSee('Beras Publik');
    }

    public function test_order_success_page_requires_a_signed_url(): void
    {
        [, $productUnit] = $this->publicProduct();

        $response = $this->post('/pesan', [
            'customer_name' => 'Pembeli Website',
            'phone' => '628123456789',
            'items' => [['product_unit_id' => $productUnit->id, 'quantity' => 1]],
        ]);

        $signedUrl = $response->headers->get('Location');
        $this->assertNotNull($signedUrl);
        $this->assertStringContainsString('signature=', $signedUrl);

        $successPath = parse_url($signedUrl, PHP_URL_PATH);
        $this->get($successPath)
            ->assertForbidden();

        $this->get($signedUrl)
            ->assertOk()
            ->assertSee('Pesanan berhasil dikirim');
    }

    public function test_customer_help_page_is_available(): void
    {
        $this->get('/bantuan')
            ->assertOk()
            ->assertSee('Bagaimana cara memesan beras?')
            ->assertSee('https://wa.me/6288227660656', false);
    }

    public function test_web_order_form_rejects_private_product(): void
    {
        $product = Product::create([
            'name' => 'Beras Privat',
            'category' => 'beras',
            'default_sale_price' => 12000,
            'is_sellable' => true,
            'is_public' => false,
            'is_active' => true,
        ]);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg-private']);
        $productUnit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'kg_per_unit' => 1,
            'is_sale_unit' => true,
        ]);

        $this->expectException(ValidationException::class);

        app(WebOrderService::class)->create([
            'customer_name' => 'Pembeli',
            'phone' => '628123456789',
            'items' => [[
                'product_unit_id' => $productUnit->id,
                'quantity' => 2,
            ]],
        ]);
    }

    public function test_kasir_and_admin_can_manage_web_orders(): void
    {
        [, $productUnit] = $this->publicProduct();
        $order = app(WebOrderService::class)->create([
            'customer_name' => 'Pembeli',
            'phone' => '628123456789',
            'items' => [['product_unit_id' => $productUnit->id, 'quantity' => 1]],
        ]);

        $kasir = $this->userWithRole('kasir');
        $this->actingAs($kasir)
            ->get('/pesanan-website')
            ->assertOk();

        $this->actingAs($kasir)
            ->put("/pesanan-website/{$order->id}/status", ['status' => 'approved'])
            ->assertRedirect();

        $this->assertDatabaseHas('web_orders', [
            'id' => $order->id,
            'status' => 'approved',
        ]);
    }

    public function test_operator_cannot_manage_web_orders(): void
    {
        $operator = $this->userWithRole('operator');

        $this->actingAs($operator)
            ->get('/pesanan-website')
            ->assertForbidden();
    }
}
