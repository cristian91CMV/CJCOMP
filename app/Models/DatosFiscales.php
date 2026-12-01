<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatosFiscales extends Model
{
    protected $table = 'datos_fiscales';

    protected $fillable = ['cliente_id', 'razon_social', 'nit'];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }
}
