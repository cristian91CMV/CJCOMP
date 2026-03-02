<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Cliente;

use Illuminate\Notifications\Notifiable;

class Servicio extends Model
{
    use SoftDeletes, Notifiable;
    protected $fillable = [
        'nombre_servicio',
        'descripcion',
        'estado',
        'fecha_agendada',
        'fecha_estimada_entrega',
        'fecha_finalizacion',
        'costo_servicio',
        'cliente_id',
        'deleted_by_admin_id'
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

    public function evidencias(): HasMany
    {
        return $this->hasMany(Evidencia::class);
    }
}
