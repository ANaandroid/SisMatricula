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

    /** RB-12: tarifas editables por el Administrador (clave en configuraciones => clave en config/matriculas.php). */
    public const MONTOS = ['monto_ficha_notas' => 'ficha_notas', 'monto_matricula' => 'matricula', 'monto_repitencia_por_credito' => 'repitencia_por_credito'];

    /**
     * Tarifas vigentes: las guardadas por el Administrador o, si no hay, las del .env.
     *
     * @return array{ficha_notas: float, matricula: float, repitencia_por_credito: float}
     */
    public static function montos(): array
    {
        $guardados = static::whereIn('clave', array_keys(self::MONTOS))->pluck('valor', 'clave');
        $out = [];
        foreach (self::MONTOS as $clave => $nombre) {
            $valor = $guardados[$clave] ?? null;
            $out[$nombre] = round((float) ($valor !== null && $valor !== '' ? $valor : config('matriculas.montos.'.$nombre)), 2);
        }

        return $out;
    }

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
