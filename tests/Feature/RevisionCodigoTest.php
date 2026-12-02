<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\AvisoEstudiante;
use App\Models\Estudiante;
use App\Models\Pago;
use App\Models\Programa;
use App\Services\MatriculaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Casos encontrados en la revisión de código de los bloques 1 a 5. */
class RevisionCodigoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cambio_de_correo_y_contrasena_a_la_vez_avisa_al_correo_anterior(): void
    {
        Mail::fake();
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $anterior = $est->user->email;
        $datos = $est->only(['nombres', 'apellidos', 'dni', 'programa_id', 'ciclo_actual', 'anio_ingreso']) + [
            'tipo_ingreso' => $est->tipo_ingreso->value, 'estado' => $est->estado->value,
            'email' => 'nuevo@gmail.com', 'password' => 'Nueva2026x',
        ];

        $this->actingAs($this->usuario(Rol::SECRETARIA))->put("/estudiantes/{$est->id}", $datos)->assertSessionHasNoErrors();

        Mail::assertSent(AvisoEstudiante::class, fn ($m) => $m->hasTo($anterior));
    }

    public function test_matricula_anterior_sin_montos_guardados_conserva_la_regla_de_entonces(): void
    {
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id, 'ciclo_actual' => 3]);
        // Registrada antes de la actualización: sin montos guardados y sin matrícula confirmada previa.
        $m = $est->matriculas()->create(['periodo_id' => $esc['actual']->id, 'ciclo' => 3, 'estado' => 'pendiente', 'fecha_matricula' => now()]);

        $this->assertSame(['matricula' => 100.0], app(MatriculaService::class)->montosRequeridos($m));
    }

    public function test_no_se_reabre_un_pago_cuyo_numero_de_operacion_ya_se_uso(): void
    {
        Storage::fake('local');
        $esc = $this->escenario();
        $a = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $b = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        foreach ([$a, $b] as $e) {
            $this->actingAs($e->user)->post('/matriculas');
        }
        $tesoreria = $this->usuario(Rol::TESORERIA);
        $this->actingAs($a->user)->post('/pagos', ['matricula_id' => $a->matriculas()->first()->id, 'n_operacion' => 'OP-9', 'comprobante' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]);
        $pagoA = Pago::where('estudiante_id', $a->id)->firstOrFail();
        $this->actingAs($tesoreria)->patch("/pagos/{$pagoA->id}/rechazar", ['motivo' => 'x']);
        $this->actingAs($b->user)->post('/pagos', ['matricula_id' => $b->matriculas()->first()->id, 'n_operacion' => 'OP-9', 'comprobante' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')]);

        $this->actingAs($tesoreria)->patch("/pagos/{$pagoA->id}/reabrir", ['motivo' => 'y'])->assertSessionHas('error');
        $this->assertSame('rechazado', $pagoA->refresh()->estado->value);
    }

    public function test_una_pregunta_sin_respuesta_no_gasta_el_cupo(): void
    {
        config(['services.gemini.key' => 'k', 'services.gemini.modelos' => ['m1'], 'services.gemini.limite_diario' => 1]);
        Http::fake(['*' => Http::response(['error' => ['code' => 500]], 500)]);
        $est = Estudiante::factory()->create(['programa_id' => Programa::factory()->create()->id]);
        $est->user->forceFill(['asistente_consentido_at' => now()])->save();

        $this->actingAs($est->user)->postJson('/asistente', ['pregunta' => 'Hola'])->assertStatus(503);
        $this->assertSame(0, (int) Cache::get('asistente:'.$est->id.':'.now()->format('Ymd')));
    }

    public function test_la_auditoria_muestra_si_y_no_en_los_campos_booleanos(): void
    {
        $otro = $this->usuario(Rol::TESORERIA);
        $this->actingAs($this->usuario(Rol::ADMIN))->put("/usuarios/{$otro->id}", ['name' => $otro->name, 'email' => $otro->email, 'role' => 'tesoreria', 'estado' => 0]);

        $this->assertDatabaseHas('auditoria', ['accion' => 'actualizar_usuario', 'detalle' => 'estado: sí → no']);
    }
}
