<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Periodo;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ProgramaCursoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Prueba de humo: con los datos demo, cada rol abre todas sus pantallas sin errores. */
class PantallasTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_rol_abre_sus_pantallas_sin_errores(): void
    {
        Storage::fake('local');
        $this->seed([ProgramaCursoSeeder::class, DemoSeeder::class]);
        $matricula = Matricula::where('estado', 'pagada')->firstOrFail();
        $estudiante = Estudiante::where('dni', '70000001')->firstOrFail();
        $periodo = Periodo::firstOrFail();

        $pantallas = [
            'admin@iestp.test' => ['/dashboard', '/perfil', '/auditoria', '/configuracion/pagos', '/cursos', '/cursos/create', '/estudiantes', '/estudiantes/create',
                "/estudiantes/{$estudiante->id}", "/estudiantes/{$estudiante->id}/edit", '/periodos', '/periodos/create', "/periodos/{$periodo->id}/edit",
                '/programas', '/programas/create', '/reportes/ingresos', '/reportes/ingresos?periodo_id=', '/reportes/matriculas', '/reportes/matriculas?periodo_id=',
                '/secretaria/matriculas', '/tesoreria/pagos', '/usuarios', '/usuarios/create', "/matriculas/{$matricula->id}"],
            'secretaria@iestp.test' => ['/dashboard', '/estudiantes', '/secretaria/matriculas', '/reportes/matriculas', "/matriculas/{$matricula->id}"],
            'tesoreria@iestp.test' => ['/dashboard', '/tesoreria/pagos', '/tesoreria/pagos?estado=todos', '/reportes/ingresos'],
            'estudiante@iestp.test' => ['/dashboard', '/perfil', '/matriculas', '/matriculas/create', '/pagos', '/asistente'],
            'rosa@iestp.test' => ['/dashboard', '/matriculas', "/matriculas/{$matricula->id}", '/pagos'],
            'luis@iestp.test' => ['/dashboard', '/matriculas'],
        ];

        foreach ($pantallas as $correo => $urls) {
            $this->actingAs(User::where('email', $correo)->firstOrFail());
            foreach ($urls as $url) {
                $status = $this->get($url)->status();
                $this->assertContains($status, [200, 302], "{$correo} {$url} respondió {$status}");
            }
        }
    }
}
