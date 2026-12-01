<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\DatosFiscales;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class DemoClientSeeder extends Seeder
{
    /**
     * @var array<int, array{first_name: string, last_name: string, second_last_name: string, department: string}>
     */
    private const CLIENTS = [
        ['first_name' => 'Valentina', 'last_name' => 'Mendoza', 'second_last_name' => 'Rojas', 'department' => 'SC'],
        ['first_name' => 'Andrés', 'last_name' => 'Vargas', 'second_last_name' => 'Cruz', 'department' => 'LP'],
        ['first_name' => 'Camila', 'last_name' => 'Rivera', 'second_last_name' => 'Flores', 'department' => 'CB'],
        ['first_name' => 'Mateo', 'last_name' => 'Salazar', 'second_last_name' => 'Vega', 'department' => 'SC'],
        ['first_name' => 'Daniela', 'last_name' => 'Quiroga', 'second_last_name' => 'Méndez', 'department' => 'LP'],
        ['first_name' => 'Nicolás', 'last_name' => 'Suárez', 'second_last_name' => 'Rojas', 'department' => 'OR'],
        ['first_name' => 'Valeria', 'last_name' => 'Castro', 'second_last_name' => 'López', 'department' => 'CB'],
        ['first_name' => 'Gabriel', 'last_name' => 'Paredes', 'second_last_name' => 'Ríos', 'department' => 'SC'],
        ['first_name' => 'Sofía', 'last_name' => 'Cárdenas', 'second_last_name' => 'Torres', 'department' => 'TJ'],
        ['first_name' => 'Emilio', 'last_name' => 'Molina', 'second_last_name' => 'Duarte', 'department' => 'LP'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Los clientes demo solo pueden crearse en local o testing.');
        }

        Role::firstOrCreate(['name' => 'cliente', 'guard_name' => 'web']);

        DB::transaction(function (): void {
            foreach (self::CLIENTS as $index => $data) {
                $number = $index + 1;
                $name = trim($data['first_name'].' '.$data['last_name'].' '.$data['second_last_name']);
                $email = sprintf('cliente.cjcomp%02d@cjcomp.test', $number);
                $username = sprintf('cliente_demo%02d', $number);

                $user = User::query()->where('email', $email)->first();
                if ($user !== null && (! $user->hasRole('cliente') || $user->roles()->where('name', '!=', 'cliente')->exists())) {
                    throw new RuntimeException("El correo {$email} ya pertenece a una cuenta que no es exclusivamente cliente.");
                }

                $usernameQuery = User::query()->where('username', $username);
                if ($user !== null) {
                    $usernameQuery->where('id', '<>', $user->id);
                }
                if ($usernameQuery->exists()) {
                    throw new RuntimeException("El nombre de usuario {$username} ya está en uso.");
                }

                if ($user !== null && $user->name !== $name) {
                    throw new RuntimeException("El correo {$email} ya está asociado con otro nombre.");
                }

                $user ??= new User();
                $user->forceFill([
                    'name' => $name,
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make('cliente123'),
                    'email_verified_at' => now(),
                ])->save();

                if (! $user->hasRole('cliente')) {
                    $user->assignRole('cliente');
                }

                $cliente = Cliente::query()->firstOrNew(['user_id' => $user->id]);
                if ($cliente->exists && $cliente->nombre !== $data['first_name']) {
                    throw new RuntimeException("El perfil del cliente {$email} ya tiene datos diferentes.");
                }

                $cliente->forceFill([
                    'nombre' => $data['first_name'],
                    'apellido_paterno' => $data['last_name'],
                    'apellido_materno' => $data['second_last_name'],
                    'ci_nit' => sprintf('DEMO%05d', $number),
                    'expedido' => $data['department'],
                    'telefono' => sprintf('7000%04d', $number),
                    'direccion' => sprintf('Dirección de prueba %02d', $number),
                ])->save();

                DatosFiscales::query()->updateOrCreate(
                    ['cliente_id' => $cliente->id],
                    [
                        'razon_social' => $name,
                        'nit' => sprintf('DEMO-CJCOMP-%03d', $number),
                    ]
                );
            }
        });

        $this->command?->info('DemoClientSeeder: 10 clientes demo disponibles (acceso: cliente123).');
    }
}
