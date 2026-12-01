<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class HistorialServicio extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'servicio_id',
        'cliente_id',
        'usuario_id',
        'evento',
        'estado_anterior',
        'estado_nuevo',
        'descripcion',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('El historial de servicios es inmutable.');
        });

        static::deleting(function (): never {
            throw new LogicException('El historial de servicios no se puede eliminar.');
        });
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class)->withTrashed();
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function getEventoLabelAttribute(): string
    {
        return match ($this->evento) {
            'servicio_creado' => 'Servicio registrado',
            'estado_cambiado' => 'Estado actualizado',
            'servicio_actualizado' => 'Información actualizada',
            'servicio_transferido' => 'Servicio transferido',
            'servicio_recibido' => 'Servicio asignado',
            'servicio_archivado' => 'Servicio archivado',
            'servicio_restaurado' => 'Servicio restaurado',
            'servicio_existente' => 'Registro histórico importado',
            'tecnico_asignado' => 'Servicio asignado a un técnico',
            'tecnico_reasignado' => 'Técnico responsable actualizado',
            'tecnico_desasignado' => 'Técnico retirado del servicio',
            'diagnostico_actualizado' => 'Diagnóstico técnico actualizado',
            'observaciones_tecnicas_actualizadas' => 'Observaciones técnicas actualizadas',
            'costo_servicio_actualizado' => 'Costo del servicio actualizado',
            default => 'Actividad del servicio',
        };
    }

    public function getEstadoAnteriorLabelAttribute(): ?string
    {
        return $this->estadoLabel($this->estado_anterior);
    }

    public function getEstadoNuevoLabelAttribute(): ?string
    {
        return $this->estadoLabel($this->estado_nuevo);
    }

    private function estadoLabel(?string $estado): ?string
    {
        return match ($estado) {
            'pendiente' => 'Pendiente',
            'iniciado' => 'Iniciado',
            'en_progreso' => 'En progreso',
            'completado' => 'Completado',
            'finalizado' => 'Finalizado',
            default => $estado,
        };
    }
}
