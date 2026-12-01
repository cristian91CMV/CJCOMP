<?php

namespace Database\Seeders;

use App\Models\Compra;
use App\Models\Evidencia;
use App\Models\HistorialServicio;
use App\Models\HistorialVenta;
use App\Models\Reserva;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class TechnicianSeeder extends Seeder
{
    private const LEGACY_SERVICE_DESCRIPTION = 'Registro de demostración para validar el flujo del técnico.';

    private const LEGACY_SERVICE_NAMES = [
        'Servicio de demostración técnica',
        'Servicio demo - iniciado',
        'Servicio demo - en progreso',
        'Servicio demo - completado',
        'Servicio demo - finalizado',
    ];

    /**
     * @var array<int, array{name: string, username: string, email: string}>
     */
    private const TECHNICIANS = [
        ['name' => 'Juan Armando', 'username' => 'juanarmando', 'email' => 'tecnicocjcomp1@gmail.com'],
        ['name' => 'Lucía Pérez', 'username' => 'luciaperez', 'email' => 'tecnicocjcomp2@gmail.com'],
        ['name' => 'Johan Flores', 'username' => 'johanflores', 'email' => 'tecnicocjcomp3@gmail.com'],
        ['name' => 'María Fernanda Rojas', 'username' => 'mariafernandarojas', 'email' => 'tecnicocjcomp4@gmail.com'],
        ['name' => 'Diego Méndez', 'username' => 'diegomendez', 'email' => 'tecnicocjcomp5@gmail.com'],
    ];

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        Role::firstOrCreate(['name' => 'tecnico', 'guard_name' => 'web']);

        [$removed, $preserved] = DB::transaction(function (): array {
            [$removed, $preserved] = $this->removeLegacyDemoTechnicians();

            foreach (self::TECHNICIANS as $data) {
                $user = User::query()->where('email', $data['email'])->first();
                if ($user !== null && (! $user->hasRole('tecnico') || $user->roles()->where('name', '!=', 'tecnico')->exists())) {
                    throw new RuntimeException("El correo {$data['email']} ya pertenece a una cuenta no exclusiva de técnico.");
                }

                $usernameQuery = User::query()->where('username', $data['username']);
                if ($user !== null) {
                    $usernameQuery->where('id', '<>', $user->id);
                }
                if ($usernameQuery->exists()) {
                    throw new RuntimeException("El nombre de usuario {$data['username']} ya está en uso.");
                }

                $user ??= new User();
                $user->forceFill([
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password' => Hash::make('tecnico123'),
                    'email_verified_at' => now(),
                ])->save();

                if (! $user->hasRole('tecnico')) {
                    $user->assignRole('tecnico');
                }
            }

            return [$removed, $preserved];
        });

        $this->command?->info(
            'TechnicianSeeder: 5 técnicos demo disponibles; '
            ."{$removed} cuentas antiguas sin otras relaciones eliminadas y {$preserved} conservadas por tener otros datos."
        );
    }

    /**
     * Delete only legacy demo accounts with no customer, sales, evidence, or non-demo service links.
     *
     * @return array{int, int}
     */
    private function removeLegacyDemoTechnicians(): array
    {
        $legacyServices = Servicio::withTrashed()
            ->where('descripcion', self::LEGACY_SERVICE_DESCRIPTION)
            ->whereIn('nombre_servicio', self::LEGACY_SERVICE_NAMES);
        $technicianIds = (clone $legacyServices)
            ->whereNotNull('tecnico_id')
            ->distinct()
            ->pluck('tecnico_id');

        $removed = 0;
        $preserved = 0;

        foreach ($technicianIds as $technicianId) {
            $technician = User::query()->find($technicianId);
            if ($technician === null || ! $technician->hasRole('tecnico')) {
                continue;
            }

            $seededServiceIds = (clone $legacyServices)
                ->where('tecnico_id', $technician->id)
                ->pluck('id');
            $hasNonDemoService = Servicio::withTrashed()
                ->where('tecnico_id', $technician->id)
                ->whereNotIn('id', $seededServiceIds)
                ->exists();
            $hasOtherRole = $technician->roles()->where('name', '!=', 'tecnico')->exists();
            $hasCustomerProfile = $technician->cliente()->exists();
            $hasSales = Venta::query()
                ->where('user_id', $technician->id)
                ->orWhere('anulado_por', $technician->id)
                ->orWhere('devuelta_por', $technician->id)
                ->exists();
            $hasPurchases = Compra::query()->where('user_id', $technician->id)->exists();
            $hasReservations = Reserva::query()
                ->where('user_id', $technician->id)
                ->orWhere('whatsapp_confirmed_by', $technician->id)
                ->orWhere('cancelled_by', $technician->id)
                ->exists();
            $hasSalesHistory = HistorialVenta::query()->where('id_usuario', $technician->id)->exists();
            $hasEvidence = Evidencia::query()->where('usuario_id', $technician->id)->exists();
            $hasOtherServiceHistory = HistorialServicio::query()
                ->where('usuario_id', $technician->id)
                ->whereNotIn('servicio_id', $seededServiceIds)
                ->exists();

            if (
                $hasNonDemoService
                || $hasOtherRole
                || $hasCustomerProfile
                || $hasSales
                || $hasPurchases
                || $hasReservations
                || $hasSalesHistory
                || $hasEvidence
                || $hasOtherServiceHistory
            ) {
                $preserved++;
                continue;
            }

            DB::transaction(fn () => $technician->delete());
            $removed++;
        }

        return [$removed, $preserved];
    }

    private function ensureDemoEnvironment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Los técnicos demo solo pueden crearse en local o testing.');
        }
    }
}
