<?php

namespace Tests\Feature;

use App\Mail\RespaldoBaseDatos;
use App\Models\User;
use App\Services\RespaldoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Respaldos automáticos: volcado restaurable, archivos privados, rotación y copia por correo. */
class RespaldoTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = app(RespaldoService::class)->directorio();
        File::deleteDirectory($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_el_volcado_incluye_estructura_y_datos_pero_no_las_sesiones(): void
    {
        User::factory()->create(['name' => "O'Brien \"Prueba\"", 'email' => 'respaldo@iestp.test']);

        $ruta = app(RespaldoService::class)->respaldarBaseDeDatos();
        $sql = gzdecode(file_get_contents($ruta));

        $sqlite = DB::getDriverName() === 'sqlite';
        $q = fn (string $t) => $sqlite ? "\"{$t}\"" : "`{$t}`";
        $this->assertStringContainsString('CREATE TABLE '.$q('users'), $sql);
        $this->assertStringContainsString("'respaldo@iestp.test'", $sql);
        // Comillas escapadas según el motor (SQLite duplica la comilla; MariaDB usa barra invertida).
        $this->assertStringContainsString($sqlite ? "'O''Brien \"Prueba\"'" : "'O\\'Brien \\\"Prueba\\\"'", $sql);
        $this->assertStringContainsString('CREATE TABLE '.$q('sessions'), $sql);
        $this->assertStringNotContainsString('INSERT INTO '.$q('sessions'), $sql);
    }

    public function test_comando_respalda_rota_y_envia_copia(): void
    {
        Mail::fake();
        config(['matriculas.respaldos.correo' => 'respaldos@iestp.test', 'matriculas.respaldos.conservar' => 2]);
        File::ensureDirectoryExists($this->dir);
        foreach (['20260101-000000', '20260102-000000', '20260103-000000'] as $fecha) {
            File::put($this->dir."/bd-{$fecha}.sql.gz", 'x');
        }

        $this->artisan('respaldo:crear --sin-archivos')->assertSuccessful();

        $restantes = collect(File::glob($this->dir.'/bd-*.sql.gz'))->map(fn ($r) => basename($r))->sort()->values();
        $this->assertCount(2, $restantes);
        $this->assertSame('bd-20260103-000000.sql.gz', $restantes[0]); // se borraron los dos más antiguos
        Mail::assertSent(RespaldoBaseDatos::class, fn ($m) => $m->hasTo('respaldos@iestp.test') && str_ends_with($m->ruta, '.sql.gz') && count($m->attachments()) === 1);
    }
}
