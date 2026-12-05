<?php

namespace App\Console\Commands;

use App\Models\ClienteApi;
use App\Services\AuditoriaService;
use Illuminate\Console\Command;

/**
 * RF-29: crea (o revoca) el token con el que un sistema externo usa la API.
 * El token se muestra UNA sola vez; en la base de datos solo queda su hash.
 *
 * Fase 7.3: cada token caduca (90 días por defecto). Rotación sin cortar el servicio:
 *   1. integracion:token                       (crea uno nuevo; el viejo sigue valiendo)
 *   2. poner el nuevo en el .env del Académico y «php artisan optimize» allí
 *   3. probar la sincronización
 *   4. integracion:token --revocar-anteriores  (deja solo el más reciente)
 */
class TokenIntegracion extends Command
{
    protected $signature = 'integracion:token
        {nombre=Sistema Académico : Nombre del sistema que usará la API}
        {--dias= : Días de vida del token nuevo (por defecto API_TOKEN_DIAS, 90; máximo 365)}
        {--listar : Muestra los tokens vigentes y cuándo vencen}
        {--revocar-anteriores : Revoca todos sus tokens menos el más reciente (último paso de la rotación)}
        {--revocar : Revoca todos sus tokens y lo desactiva}';

    protected $description = 'Crea, lista, rota o revoca el token de la API para el Sistema Académico';

    public function handle(AuditoriaService $auditoria): int
    {
        $nombre = trim((string) $this->argument('nombre'));
        $existente = ClienteApi::where('nombre', $nombre)->first();

        if ($this->option('listar') || $this->option('revocar') || $this->option('revocar-anteriores')) {
            if (! $existente) {
                $this->error("No existe el cliente «{$nombre}».");

                return self::FAILURE;
            }
        }

        if ($this->option('listar')) {
            $this->table(['Id', 'Creado', 'Vence', 'Último uso'], $existente->tokens()->orderBy('id')->get()->map(fn ($t) => [
                $t->id, $t->created_at->format('Y-m-d H:i'),
                $t->expires_at ? $t->expires_at->format('Y-m-d').($t->expires_at->isPast() ? ' (VENCIDO)' : ' (en '.(int) ceil(now()->diffInDays($t->expires_at)).' días)') : 'nunca',
                $t->last_used_at?->format('Y-m-d H:i') ?? '—',
            ]));

            return self::SUCCESS;
        }

        if ($this->option('revocar')) {
            $revocados = $existente->tokens()->delete();
            $existente->update(['estado' => false]);
            $auditoria->registrar('revocar_token_api', $existente, "{$revocados} token(s) revocado(s)");
            $this->info("Cliente «{$nombre}» desactivado; {$revocados} token(s) revocado(s).");

            return self::SUCCESS;
        }

        if ($this->option('revocar-anteriores')) {
            $ultimo = $existente->tokens()->max('id');
            $revocados = $existente->tokens()->where('id', '<', $ultimo)->delete();
            $auditoria->registrar('revocar_token_api', $existente, "{$revocados} token(s) anterior(es) revocado(s); queda el #{$ultimo}");
            $this->info("{$revocados} token(s) anterior(es) revocado(s); sigue vigente solo el más reciente (#{$ultimo}).");

            return self::SUCCESS;
        }

        $dias = (int) ($this->option('dias') ?? config('matriculas.api.token_dias'));
        if ($dias < 1 || $dias > 365) {
            $this->error('Los días de vida del token deben estar entre 1 y 365.');

            return self::FAILURE;
        }

        $cliente = $existente ?? ClienteApi::create(['nombre' => $nombre]);
        $cliente->update(['estado' => true]);
        $vence = now()->addDays($dias);
        $token = $cliente->createToken('integracion', ClienteApi::HABILIDADES, $vence);
        $auditoria->registrar('crear_token_api', $cliente, 'Habilidades: '.implode(', ', ClienteApi::HABILIDADES).' · vence '.$vence->format('Y-m-d'));

        $this->info("Token para «{$nombre}» (cópielo ahora: no se vuelve a mostrar):");
        $this->line($token->plainTextToken);
        $this->comment("Vence el {$vence->format('Y-m-d')} ({$dias} días): rótelo antes.");
        $this->comment('Guárdelo en el .env del Sistema Académico como MATRICULA_API_TOKEN. Cuando funcione, revoque los anteriores con --revocar-anteriores.');

        return self::SUCCESS;
    }
}
