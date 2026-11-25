<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CP-01 (RF-01) y CP-02 (RF-02). */
class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_valido_abre_el_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'Secreto_123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secreto_123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_invalido_muestra_error(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_usuario_desactivado_no_puede_ingresar(): void
    {
        $user = User::factory()->create(['password' => 'Secreto_123', 'estado' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secreto_123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_cierra_la_sesion(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_cada_rol_solo_accede_a_sus_rutas(): void
    {
        $this->actingAs($this->usuario(Rol::ESTUDIANTE))->get('/tesoreria/pagos')->assertForbidden();
        $this->actingAs($this->usuario(Rol::ESTUDIANTE))->get('/periodos')->assertForbidden();
        $this->actingAs($this->usuario(Rol::TESORERIA))->get('/estudiantes')->assertForbidden();
        $this->actingAs($this->usuario(Rol::SECRETARIA))->get('/usuarios')->assertForbidden();
        $this->actingAs($this->usuario(Rol::ADMIN))->get('/usuarios')->assertOk();
        $this->actingAs($this->usuario(Rol::TESORERIA))->get('/tesoreria/pagos')->assertOk();
    }

    public function test_login_muestra_identidad_y_ayudas_de_acceso(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('img/logo-iestp.png')        // escudo del instituto
            ->assertSee('img/logo-apsti.jpg')        // logo del programa de estudios
            ->assertSee('data-ver-contrasena', false) // mostrar/ocultar contraseña
            ->assertSee('Bloq Mayús')
            ->assertSee(route('password.request'))
            ->assertDontSee('AdminLTELogo');
    }
}
