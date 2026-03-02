<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Cliente;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        $admins = [
            [
                'name'  => 'Cristian',
                'email' => 'cristianfloocv@gmail.com',
            ],
            [
                'name'  => 'Vladimir',
                'email' => 'cjcompsite2025@gmail.com',
            ],
        ];

        foreach ($admins as $data) {

            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name'     => $data['name'],
                    'password' => Hash::make('admin123'),
                ]
            );

            // Evita duplicados
            if (!$user->hasRole('admin')) {
                $user->assignRole($adminRole);
            }
        }
    }
}
