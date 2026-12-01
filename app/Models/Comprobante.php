<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comprobante extends Model
{
    protected $table = 'comprobantes';

    protected $primaryKey = 'id_comprobante';

    protected $fillable = [
        'venta_id',
        'imagen',
        'fecha_envio',
        'estado',
        'motivo_rechazo',
    ];

    protected $casts = [
        'fecha_envio' => 'datetime',
    ];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }
}
