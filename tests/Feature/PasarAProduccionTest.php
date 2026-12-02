<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\AvisoEstudiante;
use App\Models\Configuracion;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Programa;
use App\Models\User;
use App\Services\RespaldoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Paso de la demostración a producción real. */
class PasarAProduccionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(app(RespaldoService::class)->directorio());
        parent::tearDown();
    }

    public function test_exige_confirmacion_y_correo(): void
    {
        $this->usuario(Rol::ADMIN);
        $this->artisan('sistema:produccion --correo=admin@instituto.pe')->assertFailed();
        $this->artisan('sistema:produccion --confirmar')->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_borra_datos_de_prueba_conserva_catalogos_y_crea_el_administrador(): void
    {
        Mail::fake();
        Storage::fake('local');
        $esc = $this->escenario();
        $this->regular($esc);
        $this->usuario(Rol::ADMIN);
        Configuracion::guardar('yape_numero', '987654321');
        Storage::disk('local')->put('vouchers/1/v.pdf', 'x');
        Storage::disk('local')->put('configuracion/qr.png', 'x');
        $cursos = Curso::count();

        $this->artisan('sistema:produccion --correo=Admin@Instituto.pe --nombre="Jefa de Sistemas" --confirmar')->assertSuccessful();

        $this->assertSame(0, Estudiante::count());
        $this->assertDatabaseCount('matriculas', 0);
        $this->assertDatabaseCount('notas', 0);
        $this->assertDatabaseCount('periodos', 0);
        $this->assertSame(1, Programa::count());
        $this->assertSame($cursos, Curso::count());
        $this->assertSame('987654321', Configuracion::valor('yape_numero'));
        Storage::disk('local')->assertMissing('vouchers/1/v.pdf');
        Storage::disk('local')->assertExists('configuracion/qr.png');

        $admin = User::sole();
        $this->assertSame('admin@instituto.pe', $admin->email);
        $this->assertSame(Rol::ADMIN, $admin->role);
        $this->assertDatabaseHas('auditoria', ['accion' => 'pasar_a_produccion', 'user_id' => $admin->id]);
        Mail::assertSent(AvisoEstudiante::class, fn ($m) => $m->hasTo('admin@instituto.pe') && $m->asunto === 'Restablecer contraseña');
        $this->assertNotEmpty(File::glob(app(RespaldoService::class)->directorio().'/bd-*.sql.gz')); // respaldo previo
    }
}
