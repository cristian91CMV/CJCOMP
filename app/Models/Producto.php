<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    protected $fillable = [
        'sku',
        'nombre',
        'descripcion',
        'marca',
        'modelo',
        'precio',
        'costo_pmp',
        'stock_fisico',
        'stock_reservado',
        'stock_seguridad',
        'punto_reorden',
        'categoria_abc'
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
     * Get the available stock (physical - reserved).
     */
    public function getStockDisponibleAttribute(): int
    {
        return max(0, $this->stock_fisico - $this->stock_reservado);
    }

    /**
     * Compatible attribute for legacy views.
     */
    public function getStockAttribute(): int
    {
        return $this->stock_disponible;
    }
}
