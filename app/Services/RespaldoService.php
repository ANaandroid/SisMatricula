<?php

namespace App\Services;

use App\Mail\RespaldoBaseDatos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use ZipArchive;

/**
 * Respaldo de la base de datos (SQL comprimido) y de los archivos privados (vouchers y QR).
 *
 * El volcado se hace en PHP, sin mysqldump: el hosting compartido no siempre permite
 * ejecutar binarios. El .sql.gz resultante se restaura con phpMyAdmin → Importar.
 */
class RespaldoService
{
    /** Tablas volátiles: se respalda su estructura pero no sus datos. */
    private const SIN_DATOS = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    private const FILAS_POR_INSERT = 200;

    public function directorio(): string
    {
        // Fuera de public/ y fuera del disco «local» (no se respalda a sí mismo). Las pruebas usan otra carpeta.
        $propio = config('matriculas.respaldos.directorio');

        return $propio ? base_path($propio) : storage_path('app/respaldos');
    }

    /** Crea bd-AAAAMMDD-HHMMSS.sql.gz y devuelve su ruta. */
    public function respaldarBaseDeDatos(): string
    {
        File::ensureDirectoryExists($this->directorio());
        $ruta = $this->directorio().'/bd-'.now()->format('Ymd-His').'.sql.gz';
        $gz = gzopen($ruta, 'wb6');
        if ($gz === false) {
            throw new RuntimeException('No se pudo crear '.$ruta);
        }

        try {
            $this->volcar(fn (string $sql) => gzwrite($gz, $sql));
        } finally {
            gzclose($gz);
        }

        return $ruta;
    }

    /** Crea archivos-AAAAMMDD-HHMMSS.zip con storage/app/private (vouchers y QR). Null si no hay archivos. */
    public function respaldarArchivos(): ?string
    {
        $origen = storage_path('app/private');
        $archivos = File::isDirectory($origen) ? File::allFiles($origen) : [];
        if ($archivos === []) {
            return null;
        }

        File::ensureDirectoryExists($this->directorio());
        $ruta = $this->directorio().'/archivos-'.now()->format('Ymd-His').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear '.$ruta);
        }
        foreach ($archivos as $archivo) {
            $zip->addFile($archivo->getPathname(), $archivo->getRelativePathname());
        }
        $zip->close();

        return $ruta;
    }

    /** Borra los respaldos más antiguos y conserva los últimos $conservar de cada tipo. Devuelve cuántos borró. */
    public function rotar(int $conservar): int
    {
        $borrados = 0;
        foreach (['bd-*.sql.gz', 'archivos-*.zip'] as $patron) {
            $viejos = collect(File::glob($this->directorio().'/'.$patron))->sort()->reverse()->slice(max(1, $conservar));
            foreach ($viejos as $ruta) {
                File::delete($ruta);
                $borrados++;
            }
        }

        return $borrados;
    }

    /** Copia fuera del servidor: envía el respaldo de la BD por correo si no supera el tamaño máximo. */
    public function enviarPorCorreo(string $ruta, string $destino, int $maxMb = 15): bool
    {
        if (filesize($ruta) > $maxMb * 1024 * 1024) {
            return false;
        }
        Mail::to($destino)->send(new RespaldoBaseDatos($ruta));

        return true;
    }

    /** Escribe el volcado SQL completo mediante $escribir. */
    private function volcar(callable $escribir): void
    {
        $conexion = DB::connection();
        $driver = $conexion->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException('Motor de base de datos no soportado para respaldo: '.$driver);
        }
        $esMysql = $driver !== 'sqlite';
        $q = fn (string $nombre) => $esMysql ? '`'.str_replace('`', '``', $nombre).'`' : '"'.str_replace('"', '""', $nombre).'"';

        $escribir('-- Respaldo del Sistema de Matrículas IESTP-ESPINAR'."\n"
            .'-- Base de datos: '.$conexion->getDatabaseName().' · '.now()->toDateTimeString()."\n\n");
        if ($esMysql) {
            $escribir("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
        }

        foreach ($this->tablas($driver) as $tabla) {
            $crear = $esMysql
                ? DB::selectOne('SHOW CREATE TABLE '.$q($tabla))->{'Create Table'}
                : DB::selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $tabla])->sql;
            $escribir('DROP TABLE IF EXISTS '.$q($tabla).";\n".$crear.";\n\n");

            if (in_array($tabla, self::SIN_DATOS, true)) {
                continue;
            }
            $this->volcarDatos($tabla, $q, $escribir);
        }

        if ($esMysql) {
            $escribir("SET FOREIGN_KEY_CHECKS=1;\n");
        }
    }

    /** @return list<string> */
    private function tablas(string $driver): array
    {
        if ($driver === 'sqlite') {
            return collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"))
                ->pluck('name')->all();
        }

        return collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn ($fila) => array_values((array) $fila)[0])->sort()->values()->all();
    }

    private function volcarDatos(string $tabla, callable $q, callable $escribir): void
    {
        $pdo = DB::connection()->getPdo();
        $lote = [];
        $columnas = null;
        $vaciar = function () use (&$lote, &$columnas, $tabla, $q, $escribir) {
            if ($lote !== []) {
                $escribir('INSERT INTO '.$q($tabla).' ('.implode(', ', array_map($q, $columnas)).") VALUES\n"
                    .implode(",\n", $lote).";\n");
                $lote = [];
            }
        };

        // cursor(): lee fila por fila sin cargar la tabla completa en memoria.
        foreach (DB::table($tabla)->cursor() as $fila) {
            $fila = (array) $fila;
            $columnas ??= array_keys($fila);
            $lote[] = '('.implode(', ', array_map(fn ($v) => match (true) {
                $v === null => 'NULL',
                is_int($v), is_float($v) => (string) $v,
                is_bool($v) => $v ? '1' : '0',
                default => $pdo->quote((string) $v),
            }, $fila)).')';
            if (count($lote) >= self::FILAS_POR_INSERT) {
                $vaciar();
            }
        }
        $vaciar();
        $escribir("\n");
    }
}
