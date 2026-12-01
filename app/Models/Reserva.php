<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reserva extends Model
{
    protected $fillable = [
        'user_id',
        'producto_id',
        'venta_id',
        'estado',
        'expires_at',
        'cantidad',
        'whatsapp_confirmed_at',
        'whatsapp_confirmed_by',
        'cancelled_at',
        'cancelled_by',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'whatsapp_confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'cantidad' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'whatsapp_confirmed_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isWhatsAppRequest(): bool
    {
        return $this->venta_id === null;
    }

    public function holdsStock(): bool
    {
        return $this->estado === 'pendiente'
            && $this->cancelled_at === null
            && (! $this->isWhatsAppRequest() || $this->whatsapp_confirmed_at !== null);
    }
}
