<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Parámetros clave → valor editables por el Administrador (RF-22). */
class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['clave', 'valor'];

    /** Claves de los datos de pago que se muestran al estudiante. */
    public const PAGO = ['yape_numero', 'yape_titular', 'banco_nombre', 'banco_cuenta', 'banco_cci', 'banco_titular', 'pago_instrucciones', 'pago_qr'];

    public static function valor(string $clave, ?string $defecto = null): ?string
    {
        return static::find($clave)?->valor ?? $defecto;
    }

    /** @return array<string, ?string> */
    public static function datosPago(): array
    {
        $guardados = static::whereIn('clave', self::PAGO)->pluck('valor', 'clave');

        return collect(self::PAGO)->mapWithKeys(fn ($c) => [$c => $guardados[$c] ?? null])->all();
    }

    public static function guardar(string $clave, ?string $valor): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }
}
