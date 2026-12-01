<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class Servicio extends Model
{
    use Notifiable, SoftDeletes;

    protected $fillable = [
        'nombre_servicio',
        'descripcion',
        'estado',
        'fecha_agendada',
        'fecha_estimada_entrega',
        'fecha_finalizacion',
        'costo_servicio',
        'cliente_id',
        'tecnico_id',
        'diagnostico_tecnico',
        'observaciones_tecnicas',
        'deleted_by_admin_id',
    ];

    protected $casts = [
        'fecha_agendada' => 'date',
        'fecha_estimada_entrega' => 'date',
        'fecha_finalizacion' => 'datetime',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function evidencias(): HasMany
    {
        return $this->hasMany(Evidencia::class);
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialServicio::class)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
