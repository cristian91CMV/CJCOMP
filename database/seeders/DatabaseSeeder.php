<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
            ProductoSeeder::class,
            CompraProveedorSeeder::class,
            TechnicianSeeder::class,
            DemoClientSeeder::class,
            DemoSalesServicesSeeder::class,
        ]);
    }
}
