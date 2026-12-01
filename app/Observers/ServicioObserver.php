<?php

namespace App\Observers;

use App\Models\HistorialServicio;
use App\Models\Servicio;
use App\Models\User;
use App\Notifications\ServicioAsignado;
use App\Notifications\ServicioActualizado;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Auth;

class ServicioObserver
{
    public function created(Servicio $servicio): void
    {
        $this->registrarHistorial($servicio, 'servicio_creado', null, $servicio->estado, 'Servicio técnico registrado.');

        if ($servicio->tecnico_id) {
            $tecnico = User::find($servicio->tecnico_id);
            $this->registrarHistorial(
                $servicio,
                'tecnico_asignado',
                null,
                null,
                'Servicio asignado a '.($tecnico?->name ?? 'un técnico').'.'
            );
            $tecnico?->notify(new ServicioAsignado($servicio));
        }

        Notification::send(
            User::whereHas('roles', fn ($query) => $query->whereIn('name', ['admin', 'tecnico']))->get(),
            new \App\Notifications\ServicioAgendado($servicio)
        );
    }

    public function updated(Servicio $servicio): void
    {
        $previous = $servicio->getRawOriginal();
        $estadoAnterior = $previous['estado'] ?? null;
        $estadoNuevo = $servicio->estado;
        $estadoCambio = $servicio->wasChanged('estado');
        $clienteAnterior = (int) ($previous['cliente_id'] ?? $servicio->cliente_id);
        $clienteActual = (int) $servicio->cliente_id;
        $clienteCambio = $clienteAnterior !== $clienteActual;

        if ($clienteCambio) {
            $this->registrarHistorial(
                $servicio,
                'servicio_transferido',
                $estadoAnterior,
                $estadoNuevo,
                'Servicio transferido a otro cliente.',
                $clienteAnterior
            );
            $this->registrarHistorial(
                $servicio,
                'servicio_recibido',
                $estadoAnterior,
                $estadoNuevo,
                'Servicio recibido por el cliente.'
            );
        }

        if ($estadoCambio) {
            $this->registrarHistorial(
                $servicio,
                'estado_cambiado',
                $estadoAnterior,
                $estadoNuevo,
                'Estado actualizado a '.str_replace('_', ' ', $estadoNuevo).'.'
            );
        }

        if ($servicio->wasChanged('tecnico_id')) {
            $tecnicoAnteriorId = $previous['tecnico_id'] ?? null;
            $tecnicoNuevoId = $servicio->tecnico_id;
            $tecnicoAnterior = $tecnicoAnteriorId ? User::find($tecnicoAnteriorId)?->name : null;
            $tecnicoNuevo = $tecnicoNuevoId ? User::find($tecnicoNuevoId)?->name : null;
            $evento = match (true) {
                ! $tecnicoAnteriorId && $tecnicoNuevoId => 'tecnico_asignado',
                $tecnicoAnteriorId && ! $tecnicoNuevoId => 'tecnico_desasignado',
                default => 'tecnico_reasignado',
            };
            $descripcion = match ($evento) {
                'tecnico_asignado' => 'Servicio asignado a '.($tecnicoNuevo ?? 'un técnico').'.',
                'tecnico_desasignado' => 'Se retiró la asignación de '.($tecnicoAnterior ?? 'un técnico').'.',
                default => 'Responsable cambiado de '.($tecnicoAnterior ?? 'técnico anterior').' a '.($tecnicoNuevo ?? 'técnico nuevo').'.',
            };

            $this->registrarHistorial($servicio, $evento, null, null, $descripcion);

            if ($tecnicoNuevoId) {
                User::find($tecnicoNuevoId)?->notify(new ServicioAsignado($servicio));
            }
        }

        if ($servicio->wasChanged('diagnostico_tecnico')) {
            $this->registrarHistorial(
                $servicio,
                'diagnostico_actualizado',
                null,
                null,
                'Diagnóstico técnico actualizado.'
            );
        }

        if ($servicio->wasChanged('observaciones_tecnicas')) {
            $this->registrarHistorial(
                $servicio,
                'observaciones_tecnicas_actualizadas',
                null,
                null,
                'Observaciones técnicas actualizadas.'
            );
        }

        if ($servicio->wasChanged('costo_servicio')) {
            $this->registrarHistorial(
                $servicio,
                'costo_servicio_actualizado',
                $estadoAnterior,
                $estadoNuevo,
                'Costo del servicio actualizado.'
            );
        }

        if (
            ! $clienteCambio
            && ! $estadoCambio
            && ! $servicio->wasChanged('tecnico_id')
            && ! $servicio->wasChanged('diagnostico_tecnico')
            && ! $servicio->wasChanged('observaciones_tecnicas')
            && ! $servicio->wasChanged('costo_servicio')
        ) {
            $this->registrarHistorial($servicio, 'servicio_actualizado', $estadoAnterior, $estadoNuevo);
        }

        if ($estadoCambio) {
            $user = $servicio->cliente->user ?? null;
            if ($user) {
                $user->notify(new \App\Notifications\ServicioCompletado($servicio, $servicio->estado));
            }

            $staff = User::whereHas('roles', fn ($query) => $query->whereIn('name', ['admin', 'tecnico']))
                ->whereKeyNot(Auth::id())
                ->get();
            Notification::send(
                $staff,
                new ServicioActualizado($servicio, $servicio->estado)
            );
        }
    }

    public function deleted(Servicio $servicio): void
    {
        if ($servicio->trashed()) {
            $this->registrarHistorial($servicio, 'servicio_archivado', $servicio->estado, $servicio->estado);
        }
    }

    public function restored(Servicio $servicio): void
    {
        $this->registrarHistorial($servicio, 'servicio_restaurado', $servicio->estado, $servicio->estado);
    }

    private function registrarHistorial(
        Servicio $servicio,
        string $evento,
        ?string $estadoAnterior,
        ?string $estadoNuevo,
        ?string $descripcion = null,
        ?int $clienteId = null
    ): void {
        HistorialServicio::create([
            'servicio_id' => $servicio->id,
            'cliente_id' => $clienteId ?? $servicio->cliente_id,
            'usuario_id' => Auth::id() ?? $servicio->deleted_by_admin_id,
            'evento' => $evento,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'descripcion' => $descripcion,
            'created_at' => now(),
        ]);
    }
}
