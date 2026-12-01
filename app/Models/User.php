<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use App\Notifications\PasswordResetLinkNotification;

class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasRoles;
    use Notifiable;
    use MustVerifyEmailTrait;

    protected $fillable = [
        'name',
        'username',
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

    protected static function booted(): void
    {
        static::updating(function (self $user): void {
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
        });
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new PasswordResetLinkNotification($token));
    }

    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class);
    }

    public function historialVentas(): HasMany
    {
        return $this->hasMany(HistorialVenta::class, 'id_usuario');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    /**
     * Servicios asociados al cliente (vía Cliente)
     */
    public function servicios()
    {
        return $this->hasManyThrough(\App\Models\Servicio::class, Cliente::class, 'user_id', 'cliente_id');
    }

    public function serviciosAsignados(): HasMany
    {
        return $this->hasMany(Servicio::class, 'tecnico_id');
    }

    public function getAvatarUrlAttribute()
    {
        if (!$this->avatar) {
            return asset('assets/img/avatar-default.png');
        }

        $folder = match (true) {
            $this->hasRole('admin') => 'perfiles/admins',
            $this->hasRole('tecnico') => 'perfiles/tecnicos',
            default => 'perfiles/clientes',
        };

        return asset('storage/' . $folder . '/' . $this->avatar);
    }
}
