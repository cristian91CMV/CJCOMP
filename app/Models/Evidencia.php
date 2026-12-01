<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidencia extends Model
{
    protected $fillable = [
        'servicio_id',
        'archivo_ruta',
        'descripcion_progreso',
        'usuario_id',
        'disco',
    ];

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function getUrlAttribute(): string
    {
        return route('evidencias.archivo', $this);
    }
}

