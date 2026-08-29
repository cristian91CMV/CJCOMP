<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidencia extends Model
{
    protected $fillable = [
        'servicio_id',
        'archivo_ruta',
        'descripcion_progreso'
    ];

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/evidencias/' . $this->archivo_ruta);
    }
}

