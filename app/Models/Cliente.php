<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cliente extends Model
{
    protected $fillable = [
        'user_id',
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'ci_nit',
        'expedido',
        'telefono',
        'direccion',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function datosFiscales(): HasOne
    {
        return $this->hasOne(DatosFiscales::class);
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }

    public function compras(): HasMany
    {
        return $this->ventas();
    }

    public function comprobantes(): HasManyThrough
    {
        return $this->hasManyThrough(Comprobante::class, Venta::class, 'cliente_id', 'venta_id', 'id', 'id');
    }

    public function servicios(): HasMany
    {
        return $this->hasMany(Servicio::class);
    }

    public function historialServicios(): HasMany
    {
        return $this->hasMany(HistorialServicio::class)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
