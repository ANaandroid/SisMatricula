<?php

namespace Tests\Unit;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoNota;
use App\Models\Matricula;
use App\Services\MatriculaService;
use App\Services\NotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pruebas de las reglas de negocio en la capa de servicios. */
class ReglasNegocioTest extends TestCase
{
    use RefreshDatabase;

    public function test_nota_aprobatoria_es_13_o_mas(): void // RB-13
    {
        $this->assertSame(EstadoNota::APROBADO, NotaService::estadoPara(13));
        $this->assertSame(EstadoNota::DESAPROBADO, NotaService::estadoPara(12.99));
    }

    public function test_cuatro_desaprobados_pendientes_mantienen_al_estudiante_apto(): void // RB-11
    {
        $esc = $this->escenario();
        $est = $this->regular($esc, [10, 10, 10]);
        $servicio = app(NotaService::class);
        $servicio->registrar($est, $esc['programa']->cursosDelCiclo(2)->first(), $esc['anterior'], 9);

        $this->assertSame(4, $est->cursosDesaprobados()->count());
        $this->assertTrue($est->refresh()->esApto());
    }

    public function test_quinto_desaprobado_pendiente_retira_al_estudiante(): void // RB-11 / RF-19
    {
        $esc = $this->escenario();
        $est = $this->regular($esc, [10, 10, 10]);
        $servicio = app(NotaService::class);
        foreach ($esc['programa']->cursosDelCiclo(2)->take(2) as $curso) {
            $servicio->registrar($est, $curso, $esc['anterior'], 8);
        }

        $this->assertSame(EstadoEstudiante::RETIRADO, $est->refresh()->estado);
        $this->assertDatabaseHas('auditoria', ['accion' => 'retirar_estudiante', 'entidad_id' => $est->id]);
    }

    public function test_aprobar_un_curso_desaprobado_reduce_el_conteo(): void // RB-11
    {
        $esc = $this->escenario();
        $est = $this->regular($esc, [10, 10, 15]);
        $curso = $esc['programa']->cursosDelCiclo(1)->first();

        app(NotaService::class)->registrar($est, $curso, $esc['actual'], 14);

        $this->assertSame(1, $est->cursosDesaprobados()->count());
    }

    public function test_montos_los_fija_el_sistema(): void // RB-12
    {
        $esc = $this->escenario();
        $est = $this->regular($esc);
        $m = Matricula::create(['estudiante_id' => $est->id, 'periodo_id' => $esc['actual']->id, 'ciclo' => 2, 'estado' => 'pendiente', 'fecha_matricula' => now()]);

        $this->assertSame(['ficha_notas' => 1.0, 'matricula' => 100.0], app(MatriculaService::class)->montosRequeridos($m));

        // Repitencia según créditos: (4 + 3) créditos × S/ 10.00 = S/ 70.00
        config(['matriculas.montos.repitencia_por_credito' => 10.0]);
        [$c1, $c2] = $esc['programa']->cursosDelCiclo(1)->take(2)->all();
        $c1->update(['creditos' => 4]);
        $c2->update(['creditos' => 3]);
        $m->detalles()->create(['curso_id' => $c1->id, 'tipo' => 'repitencia']);
        $m->detalles()->create(['curso_id' => $c2->id, 'tipo' => 'repitencia']);
        $this->assertSame(70.0, app(MatriculaService::class)->montosRequeridos($m)['repitencia']);

        // Con monto por crédito 0 no se genera el pago de repitencia
        config(['matriculas.montos.repitencia_por_credito' => 0.0]);
        $this->assertArrayNotHasKey('repitencia', app(MatriculaService::class)->montosRequeridos($m));
    }
}
