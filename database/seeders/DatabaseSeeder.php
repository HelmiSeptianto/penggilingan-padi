<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = [
            'admin' => 'Administrator',
            'operator' => 'Operator',
            'kasir' => 'Kasir',
        ];

        $this->command->newLine();

        foreach ($roles as $slug => $name) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );

            $email = "{$slug}@penggilingan.test";
            $password = Str::password(18, true, true, true, false);

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($password),
                    'role_id' => $role->id,
                ],
            );

            $this->command->line("{$name}: {$email}");
            $this->command->warn("Password {$name}: {$password}");
        }

        $this->command->newLine();
        $this->command->warn('Password hanya ditampilkan sekali. Simpan dengan aman.');

        $kg = Unit::updateOrCreate(
            ['symbol' => 'kg'],
            ['name' => 'Kilogram'],
        );

        $karung25 = Unit::updateOrCreate(
            ['symbol' => 'krg25'],
            ['name' => 'Karung 25 kg'],
        );

        foreach ([
            'Gabah Kering',
            'Beras Premium',
            'Menir',
            'Dedak',
            'Sekam',
        ] as $name) {
            $category = match ($name) {
                'Gabah Kering' => 'gabah',
                'Beras Premium' => 'beras',
                'Menir' => 'menir',
                'Dedak' => 'dedak',
                'Sekam' => 'sekam',
            };

            $product = Product::updateOrCreate(
                ['name' => $name],
                [
                    'category' => $category,
                    'is_sellable' => $category !== 'gabah',
                    'is_public' => $category === 'beras',
                    'is_active' => true,
                ],
            );

            $product->units()->updateOrCreate(
                ['unit_id' => $kg->id],
                [
                    'kg_per_unit' => 1,
                    'is_purchase_unit' => $category === 'gabah',
                    'is_sale_unit' => $category !== 'gabah',
                    'is_default_sale_unit' => $category === 'beras',
                ],
            );

            $product->units()->updateOrCreate(
                ['unit_id' => $karung25->id],
                [
                    'kg_per_unit' => 25,
                    'is_purchase_unit' => $category === 'gabah',
                    'is_sale_unit' => $category !== 'gabah',
                    'is_default_sale_unit' => false,
                ],
            );
        }
    }
}
