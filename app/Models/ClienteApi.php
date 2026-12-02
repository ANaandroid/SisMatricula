<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

/**
 * Sistema externo autorizado a usar la API (p. ej. el Sistema Académico). No inicia sesión en la web:
 * solo tiene tokens Sanctum con habilidades limitadas («catalogos:leer», «actas:enviar»).
 */
class ClienteApi extends Model implements AuthenticatableContract
{
    // Authenticatable solo para que Sanctum lo reconozca; no tiene contraseña ni sesión web.
    use Authenticatable, HasApiTokens;

    public const HABILIDADES = ['catalogos:leer', 'actas:enviar'];

    protected $table = 'clientes_api';

    protected $fillable = ['nombre', 'estado'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }

    public function actas(): HasMany
    {
        return $this->hasMany(ActaRecibida::class);
    }
}
