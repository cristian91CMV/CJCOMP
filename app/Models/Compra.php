<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    protected $table = 'compras';

    protected $fillable = ['user_id', 'razon_social', 'nit', 'comprobante', 'fecha', 'estado', 'observaciones'];

    protected $casts = ['fecha' => 'datetime'];

    public function scopeWithTotal(Builder $query): Builder
    {
        return $query->addSelect([
            'total' => DetalleCompra::query()
                ->selectRaw('COALESCE(ROUND(SUM(cantidad_compra * costo_compra), 2), 0)')
                ->whereColumn('detalle_compra.compra_id', 'compras.id'),
        ]);
    }

    public function getTotalAttribute($value): string
    {
        if ($value !== null) {
            return number_format((float) $value, 2, '.', '');
        }

        $total = $this->detalles()
            ->selectRaw('COALESCE(ROUND(SUM(cantidad_compra * costo_compra), 2), 0) AS total')
            ->value('total');

        return number_format((float) ($total ?? 0), 2, '.', '');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCompra::class);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Kardex::class);
    }
}
