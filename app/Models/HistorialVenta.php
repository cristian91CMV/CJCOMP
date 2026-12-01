<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialVenta extends Model
{
    protected $table = 'historial_ventas';

    protected $primaryKey = 'id_historial';

    public $timestamps = false;

    protected $fillable = [
        'venta_id',
        'id_usuario',
        'accion',
        'descripcion',
        'fecha',
    ];

    protected $casts = ['fecha' => 'datetime'];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario');
    }
}
