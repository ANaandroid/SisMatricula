<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\AvisoEstudiante;
use App\Models\Estudiante;
use App\Models\User;
use App\Services\NotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Hallazgos A4, M3 y M8 de la auditoría externa. */
class AdministracionTest extends TestCase
{
    use RefreshDatabase;

    private function datosUsuario(array $extra = []): array
    {
        return $extra + ['name' => 'Persona', 'email' => 'p@iestp.test', 'role' => 'tesoreria', 'estado' => 1];
    }

    public function test_el_administrador_no_se_quita_el_acceso_y_siempre_queda_uno(): void
    {
        $admin = $this->usuario(Rol::ADMIN);
        $this->actingAs($admin)->put("/usuarios/{$admin->id}", $this->datosUsuario(['email' => $admin->email, 'role' => 'tesoreria']))
            ->assertSessionHasErrors('role');
        $this->put("/usuarios/{$admin->id}", $this->datosUsuario(['email' => $admin->email, 'role' => 'admin', 'estado' => 0]))
            ->assertSessionHasErrors('role');
        $this->assertSame(Rol::ADMIN, $admin->refresh()->role);
        $this->assertTrue($admin->estado);
    }

    public function test_no_se_crean_estudiantes_desde_usuarios_y_los_cambios_de_rol_se_auditan(): void
    {
        $admin = $this->usuario(Rol::ADMIN);
        $this->actingAs($admin)->post('/usuarios', $this->datosUsuario(['role' => 'estudiante', 'password' => 'Clave2026x', 'password_confirmation' => 'Clave2026x']))
            ->assertSessionHasErrors('role');

        $otro = $this->usuario(Rol::TESORERIA);
        $this->put("/usuarios/{$otro->id}", $this->datosUsuario(['name' => $otro->name, 'email' => $otro->email, 'role' => 'secretaria']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('auditoria', ['accion' => 'actualizar_usuario', 'entidad_id' => $otro->id, 'detalle' => 'role: tesoreria → secretaria']);
    }

    public function test_las_notas_registradas_y_corregidas_quedan_auditadas(): void
    {
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $curso = $esc['programa']->cursosDelCiclo(1)->first();
        $this->actingAs($this->usuario(Rol::SECRETARIA));

        app(NotaService::class)->registrar($est, $curso, $esc['anterior'], 15);
        app(NotaService::class)->registrar($est, $curso, $esc['anterior'], 8);

        $this->assertDatabaseHas('auditoria', ['accion' => 'registrar_nota']);
        $this->assertDatabaseHas('auditoria', ['accion' => 'corregir_nota', 'detalle' => $curso->nombre.' · '.$esc['anterior']->nombre.' · 15.00 → 8']);
    }

    public function test_si_secretaria_cambia_el_correo_se_avisa_tambien_al_anterior(): void
    {
        Mail::fake();
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $anterior = $est->user->email;
        $datos = $est->only(['nombres', 'apellidos', 'dni', 'programa_id', 'ciclo_actual', 'anio_ingreso']) + [
            'tipo_ingreso' => $est->tipo_ingreso->value, 'estado' => $est->estado->value, 'email' => 'nuevo@gmail.com',
        ];

        $this->actingAs($this->usuario(Rol::SECRETARIA))->put("/estudiantes/{$est->id}", $datos)->assertSessionHasNoErrors();

        Mail::assertSent(AvisoEstudiante::class, fn ($m) => $m->hasTo('nuevo@gmail.com'));
        Mail::assertSent(AvisoEstudiante::class, fn ($m) => $m->hasTo($anterior));
        $this->assertDatabaseHas('auditoria', ['accion' => 'actualizar_cuenta_estudiante', 'entidad_id' => $est->user_id]);
    }

    public function test_el_bloqueo_de_login_es_por_cuenta_y_no_por_ip(): void
    {
        $victima = User::factory()->create(['password' => 'Correcta123']);
        $otro = User::factory()->create(['password' => 'Correcta123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $victima->email, 'password' => 'mala']);
        }
        $this->post('/login', ['email' => $victima->email, 'password' => 'Correcta123'])
            ->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Demasiados intentos fallidos', session('errors')->first('email'));

        // Otro estudiante desde la misma IP (mismo laboratorio) sí puede entrar.
        $this->post('/login', ['email' => $otro->email, 'password' => 'Correcta123'])->assertRedirect('/dashboard');
    }
}
