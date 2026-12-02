<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_login_and_logout(): void
    {
        $role = Role::create(['name' => 'Administrator', 'slug' => 'admin']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
    }

    public function test_operator_cannot_open_finance_route(): void
    {
        $role = Role::create(['name' => 'Operator', 'slug' => 'operator']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get('/keuangan')
            ->assertForbidden();
    }

    public function test_kasir_cannot_open_administration_route(): void
    {
        $role = Role::create(['name' => 'Kasir', 'slug' => 'kasir']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get('/administrasi/units')
            ->assertForbidden();
    }

    public function test_admin_can_open_administration_route(): void
    {
        $role = Role::create(['name' => 'Administrator', 'slug' => 'admin']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)->get('/administrasi/units')->assertOk();
        $this->actingAs($user)->get('/keuangan')->assertOk();
    }
}
