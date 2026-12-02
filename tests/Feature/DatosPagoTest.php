<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Configuracion;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use App\Services\MatriculaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** RF-22 (datos de pago) y RB-17 (N.° de operación único). */
class DatosPagoTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_configura_yape_y_qr_y_el_estudiante_los_ve(): void
    {
        Storage::fake('local');
        $admin = User::factory()->rol(Rol::ADMIN)->create();
        $this->actingAs($admin)->get('/configuracion/pagos')->assertOk()->assertSee('986621422');
        $this->put('/configuracion/pagos', [
            'yape_numero' => '986621422',
            'yape_titular' => 'Caja IESTP',
            'pago_qr' => UploadedFile::fake()->create('qr.png', 50, 'image/png'),
        ])->assertSessionHas('success');
        $this->assertSame('Caja IESTP', Configuracion::valor('yape_titular'));
        $this->assertNotNull(Configuracion::valor('pago_qr'));
        $this->assertDatabaseHas('auditoria', ['accion' => 'actualizar_datos_pago']);

        [$est, $m] = $this->matriculaPendiente();
        $this->actingAs($est->user)->get("/pagos/create/{$m->id}")
            ->assertOk()->assertSee('986 621 422')->assertSee('Caja IESTP')->assertSee($est->dni);
        $this->get('/pagos/qr')->assertOk();
    }

    public function test_solo_el_administrador_cambia_los_datos_de_pago(): void
    {
        $tesoreria = User::factory()->rol(Rol::TESORERIA)->create();
        $this->actingAs($tesoreria)->get('/configuracion/pagos')->assertForbidden();
        $this->put('/configuracion/pagos', ['yape_numero' => '911111111'])->assertForbidden();
    }

    public function test_numero_de_yape_invalido_se_rechaza(): void
    {
        $admin = User::factory()->rol(Rol::ADMIN)->create();
        $this->actingAs($admin)->put('/configuracion/pagos', ['yape_numero' => '12345'])->assertSessionHasErrors('yape_numero');
    }

    public function test_no_se_reutiliza_un_numero_de_operacion(): void
    {
        Storage::fake('local');
        [$a, $ma] = $this->matriculaPendiente();
        [$b, $mb] = $this->matriculaPendiente();

        $this->actingAs($a->user)->post('/pagos', ['matricula_id' => $ma->id, 'n_operacion' => '00123456', 'comprobante' => UploadedFile::fake()->create('v.jpg', 50, 'image/jpeg')])->assertSessionHas('success');
        // Mismo número con espacios y guion: también se bloquea
        $this->actingAs($b->user)->post('/pagos', ['matricula_id' => $mb->id, 'n_operacion' => '00 123-456', 'comprobante' => UploadedFile::fake()->create('v.jpg', 50, 'image/jpeg')])->assertSessionHas('error');
        $this->assertSame(0, $mb->pagos()->count());

        // Si Tesorería lo rechaza, el número vuelve a quedar libre
        $pago = $ma->pagos()->firstOrFail();
        $this->actingAs(User::factory()->rol(Rol::TESORERIA)->create())->patch("/pagos/{$pago->id}/rechazar", ['motivo' => 'Ilegible']);
        $this->actingAs($a->user)->post('/pagos', ['matricula_id' => $ma->id, 'n_operacion' => '00123456', 'comprobante' => UploadedFile::fake()->create('v2.jpg', 50, 'image/jpeg')])->assertSessionHas('success');
    }

    /** @return array{0: Estudiante, 1: Matricula} */
    private function matriculaPendiente(): array
    {
        $periodo = Periodo::activo()->first() ?? Periodo::factory()->create();
        $programa = Programa::first() ?? Programa::factory()->create();
        $est = Estudiante::factory()->create(['programa_id' => $programa->id]);
        $m = $est->matriculas()->create(['periodo_id' => $periodo->id, 'ciclo' => 1, 'estado' => 'pendiente', 'fecha_matricula' => now()]);

        return [$est, $m];
    }

    /** B2: el Administrador cambia las tarifas; las matrículas ya registradas conservan sus montos. */
    public function test_cambiar_montos_no_altera_matriculas_ya_registradas(): void
    {
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $this->actingAs($est->user)->post('/matriculas');
        $antigua = $est->matriculas()->firstOrFail();

        $this->actingAs($this->usuario(Rol::ADMIN))->put('/configuracion/pagos', [
            'monto_ficha_notas' => '2', 'monto_matricula' => '150.50', 'monto_repitencia_por_credito' => '12',
        ])->assertSessionHas('success');

        $this->assertSame(150.5, Configuracion::montos()['matricula']);
        $this->assertSame(['matricula' => 100.0], app(MatriculaService::class)->montosRequeridos($antigua->refresh()));
        $this->assertDatabaseHas('auditoria', ['accion' => 'actualizar_montos']);

        $otro = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $this->actingAs($otro->user)->post('/matriculas');
        $this->assertSame(['matricula' => 150.5], app(MatriculaService::class)->montosRequeridos($otro->matriculas()->firstOrFail()));
    }
}
