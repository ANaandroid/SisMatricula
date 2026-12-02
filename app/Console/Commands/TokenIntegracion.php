<?php

namespace App\Console\Commands;

use App\Models\ClienteApi;
use App\Services\AuditoriaService;
use Illuminate\Console\Command;

/**
 * RF-29: crea (o revoca) el token con el que un sistema externo usa la API.
 * El token se muestra UNA sola vez; en la base de datos solo queda su hash.
 */
class TokenIntegracion extends Command
{
    protected $signature = 'integracion:token
        {nombre=Sistema Académico : Nombre del sistema que usará la API}
        {--revocar : Revoca todos sus tokens y lo desactiva}';

    protected $description = 'Crea o revoca el token de la API para el Sistema Académico';

    public function handle(AuditoriaService $auditoria): int
    {
        $nombre = trim((string) $this->argument('nombre'));

        if ($this->option('revocar')) {
            $cliente = ClienteApi::where('nombre', $nombre)->first();
            if (! $cliente) {
                $this->error("No existe el cliente «{$nombre}».");

                return self::FAILURE;
            }
            $revocados = $cliente->tokens()->delete();
            $cliente->update(['estado' => false]);
            $auditoria->registrar('revocar_token_api', $cliente, "{$revocados} token(s) revocado(s)");
            $this->info("Cliente «{$nombre}» desactivado; {$revocados} token(s) revocado(s).");

            return self::SUCCESS;
        }

        $cliente = ClienteApi::firstOrCreate(['nombre' => $nombre]);
        $cliente->update(['estado' => true]);
        $token = $cliente->createToken('integracion', ClienteApi::HABILIDADES);
        $auditoria->registrar('crear_token_api', $cliente, 'Habilidades: '.implode(', ', ClienteApi::HABILIDADES));

        $this->info("Token para «{$nombre}» (cópielo ahora: no se vuelve a mostrar):");
        $this->line($token->plainTextToken);
        $this->comment('Guárdelo en el .env del Sistema Académico como MATRICULA_API_TOKEN. Los tokens anteriores siguen válidos hasta revocarlos.');

        return self::SUCCESS;
    }
}
