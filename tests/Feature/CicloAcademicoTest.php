<?php

namespace Tests\Feature;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoPeriodo;
use App\Enums\Rol;
use App\Models\Estudiante;
use App\Services\MatriculaService;
use App\Services\NotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RB-03 (ingresante = ciclo 1) y RB-19 (avance de ciclo y egreso al cerrar el período). */
class CicloAcademicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_estudiante_de_ciclo_2_sin_historial_en_el_sistema_es_regular(): void
    {
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id, 'ciclo_actual' => 2]);
        $desaprobado = $esc['programa']->cursosDelCiclo(1)->first();
        // Secretaría carga sus notas anteriores; no tiene ninguna matrícula en el sistema.
        app(NotaService::class)->registrar($est, $desaprobado, $esc['anterior'], 9);

        $this->assertFalse($est->refresh()->esIngresante());
        $this->actingAs($est->user)->get('/matriculas/create')->assertOk()
            ->assertSee($desaprobado->nombre)   // se le ofrece la repitencia
            ->assertSee('Ficha de notas');        // y paga la ficha de notas
        $this->post('/matriculas');
        $m = $est->matriculas()->firstOrFail();
        $this->assertArrayHasKey('ficha_notas', app(MatriculaService::class)->montosRequeridos($m));
    }

    public function test_estudiante_de_ciclo_1_es_ingresante(): void
    {
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id, 'ciclo_actual' => 1]);

        $this->assertTrue($est->esIngresante());
        $this->actingAs($est->user)->post('/matriculas');
        $this->assertArrayNotHasKey('ficha_notas', app(MatriculaService::class)->montosRequeridos($est->matriculas()->firstOrFail()));
    }

    public function test_al_cerrar_el_periodo_los_confirmados_pasan_de_ciclo_y_el_ultimo_ciclo_egresa(): void
    {
        $esc = $this->escenario();
        $esc['programa']->update(['duracion_ciclos' => 6]);
        $crear = function (int $ciclo, string $estado) use ($esc) {
            $e = Estudiante::factory()->create(['programa_id' => $esc['programa']->id, 'ciclo_actual' => $ciclo]);
            $e->matriculas()->create(['periodo_id' => $esc['actual']->id, 'ciclo' => $ciclo, 'estado' => $estado, 'fecha_matricula' => now()]);

            return $e;
        };
        $confirmado = $crear(2, 'confirmada');
        $ultimo = $crear(6, 'confirmada');
        $pendiente = $crear(3, 'pendiente');
        $anulado = $crear(4, 'anulada');
        $admin = $this->usuario(Rol::ADMIN);

        // Vista previa antes de cerrar
        $this->actingAs($admin)->get("/periodos/{$esc['actual']->id}/cerrar")->assertOk()
            ->assertViewHas('promover', fn ($c) => $c->pluck('estudiante_id')->all() === [$confirmado->id])
            ->assertViewHas('egresar', fn ($c) => $c->pluck('estudiante_id')->all() === [$ultimo->id]);

        $this->patch("/periodos/{$esc['actual']->id}/cerrar")->assertSessionHas('success');

        $this->assertSame(EstadoPeriodo::CERRADO, $esc['actual']->refresh()->estado);
        $this->assertSame(3, $confirmado->refresh()->ciclo_actual);
        $this->assertSame(EstadoEstudiante::EGRESADO, $ultimo->refresh()->estado);
        $this->assertSame(3, $pendiente->refresh()->ciclo_actual);
        $this->assertSame(4, $anulado->refresh()->ciclo_actual);
        $this->assertDatabaseHas('auditoria', ['accion' => 'promover_ciclo', 'entidad_id' => $confirmado->id]);
        $this->assertDatabaseHas('auditoria', ['accion' => 'egresar', 'entidad_id' => $ultimo->id]);

        // Cerrar otra vez no promueve dos veces
        $this->patch("/periodos/{$esc['actual']->id}/cerrar")->assertSessionHas('error');
        $this->get("/periodos/{$esc['actual']->id}/cerrar")->assertRedirect('/periodos');
        $this->assertSame(3, $confirmado->refresh()->ciclo_actual);
    }

    public function test_solo_el_administrador_cierra_periodos(): void
    {
        $esc = $this->escenario();
        $this->actingAs($this->usuario(Rol::SECRETARIA))->get("/periodos/{$esc['actual']->id}/cerrar")->assertForbidden();
        $this->patch("/periodos/{$esc['actual']->id}/cerrar")->assertForbidden();
    }
}
