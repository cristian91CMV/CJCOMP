<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    protected $casts = [
        'precio' => 'decimal:2',
        'stock' => 'integer',
        'stock_reservado' => 'integer',
    ];

    protected $fillable = [
        'nombre',
        'marca',
        'precio',
        'stock',
        'stock_reservado',
    ];

    public function imagenes(): HasMany
    {
        return $this->hasMany(ProductoImagen::class)->orderBy('orden')->orderBy('id');
    }

    public function detallesCompra(): HasMany
    {
        return $this->hasMany(DetalleCompra::class);
    }

    public function detallesVenta(): HasMany
    {
        return $this->hasMany(DetalleVenta::class);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Kardex::class);
    }

    public function getImagenAttribute(): ?string
    {
        return $this->imagenes->first()?->ruta;
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductoItem::class);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleOrden::class);
    }

    /* 
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Get the available stock (stock - reserved).
     */
    public function getStockDisponibleAttribute(): int
    {
        return max(0, $this->stock - $this->stock_reservado);
    }
}
