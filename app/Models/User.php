<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasRoles;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar'
    ];

    protected $hidden = [
        'password',
        'remember_token'
    ];

    protected $casts = [
        'email_verified_at' => 'datetime'
    ];

    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class);
    }

    /**
     * Servicios asociados al cliente (vía Cliente)
     */
    public function servicios()
    {
        return $this->hasManyThrough(\App\Models\Servicio::class, Cliente::class, 'user_id', 'cliente_id');
    }

    public function getAvatarUrlAttribute()
    {
        if (!$this->avatar) {
            return asset('assets/img/avatar-default.png');
        }

        $folder = $this->hasRole('admin') ? 'perfiles/admins' : 'perfiles/clientes';
        return asset('storage/' . $folder . '/' . $this->avatar);
    }
}
