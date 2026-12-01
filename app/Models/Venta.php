<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Venta extends Model
{
    protected $table = 'ventas';

    protected $fillable = [
        'user_id',
        'cliente_id',
        'metodo_pago',
        'facturada_at',
        'fecha',
        'estado',
        'observaciones',
        'anulado_at',
        'anulado_por',
        'motivo_anulacion',
        'observaciones_anulacion',
        'entregada_at',
        'devuelta_at',
        'devuelta_por',
        'observaciones_devolucion',
        'reembolso_estado',
        'reembolso_observaciones',
    ];

    protected $casts = [
        'fecha' => 'datetime',
        'facturada_at' => 'datetime',
        'anulado_at' => 'datetime',
        'entregada_at' => 'datetime',
        'devuelta_at' => 'datetime',
    ];

    public function scopeWithTotal(Builder $query): Builder
    {
        return $query->addSelect([
            'total' => DetalleVenta::query()
                ->selectRaw('COALESCE(ROUND(SUM(cantidad * precio_unitario), 2), 0)')
                ->whereColumn('detalle_venta.venta_id', 'ventas.id'),
        ]);
    }

    public function getTotalAttribute($value): string
    {
        if ($value !== null) {
            return number_format((float) $value, 2, '.', '');
        }

        $total = $this->detalles()
            ->selectRaw('COALESCE(ROUND(SUM(cantidad * precio_unitario), 2), 0) AS total')
            ->value('total');

        return number_format((float) ($total ?? 0), 2, '.', '');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function anulador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    public function receptorDevolucion(): BelongsTo
    {
        return $this->belongsTo(User::class, 'devuelta_por');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Kardex::class);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function comprobantes(): HasMany
    {
        return $this->hasMany(Comprobante::class, 'venta_id');
    }

    public function datosFiscales(): HasOne
    {
        return $this->hasOne(DatosFiscalesVenta::class, 'venta_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialVenta::class, 'venta_id');
    }
}
