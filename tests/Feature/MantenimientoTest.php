<?php

namespace Tests\Feature;

use App\Enums\EstadoPeriodo;
use App\Enums\Rol;
use App\Models\Periodo;
use App\Models\Programa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CP-03 a CP-06: CRUD con validación (RF-03 a RF-07). */
class MantenimientoTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_un_periodo_activo_a_la_vez(): void
    {
        $admin = $this->usuario(Rol::ADMIN);
        $a = Periodo::factory()->activo()->create(['nombre' => '2026-1']);
        $b = Periodo::factory()->create(['nombre' => '2026-2']);

        $this->actingAs($admin)->patch("/periodos/{$b->id}/activar")->assertSessionHas('success');

        $this->assertSame(EstadoPeriodo::INACTIVO, $a->refresh()->estado);
        $this->assertSame(EstadoPeriodo::ACTIVO, $b->refresh()->estado);
    }

    public function test_fechas_de_matricula_deben_estar_dentro_del_periodo(): void
    {
        $this->actingAs($this->usuario(Rol::ADMIN))->post('/periodos', [
            'nombre' => '2027-1', 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-07-31',
            'fecha_inicio_matricula' => '2027-02-01', 'fecha_fin_matricula' => '2027-03-10',
        ])->assertSessionHasErrors('fecha_inicio_matricula');
    }

    public function test_dni_debe_tener_8_digitos_y_ser_unico(): void
    {
        $secretaria = $this->usuario(Rol::SECRETARIA);
        $programa = Programa::factory()->create();
        $datos = ['nombres' => 'Ana', 'apellidos' => 'Pérez', 'dni' => '1234567', 'email' => 'ana@test.pe', 'password' => 'Clave_1234',
            'programa_id' => $programa->id, 'ciclo_actual' => 1, 'tipo_ingreso' => 'examen', 'anio_ingreso' => 2026, 'estado' => 'activo'];

        $this->actingAs($secretaria)->post('/estudiantes', $datos)->assertSessionHasErrors('dni');

        $this->actingAs($secretaria)->post('/estudiantes', ['dni' => '12345678'] + $datos)->assertRedirect('/estudiantes');
        $this->assertDatabaseHas('users', ['email' => 'ana@test.pe', 'role' => 'estudiante']);

        $this->actingAs($secretaria)->post('/estudiantes', ['dni' => '12345678', 'email' => 'otro@test.pe'] + $datos)->assertSessionHasErrors('dni');
    }

    public function test_no_se_elimina_un_programa_con_cursos(): void
    {
        $programa = Programa::factory()->hasCursos(1)->create();

        $this->actingAs($this->usuario(Rol::ADMIN))->delete("/programas/{$programa->id}")->assertSessionHas('error');
        $this->assertModelExists($programa);
    }

    public function test_reportes_responden_y_exportan_pdf(): void
    {
        $this->escenario();
        $this->actingAs($this->usuario(Rol::SECRETARIA))->get('/reportes/matriculas')->assertOk();
        $this->actingAs($this->usuario(Rol::SECRETARIA))->get('/reportes/matriculas?formato=pdf')->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->usuario(Rol::TESORERIA))->get('/reportes/ingresos')->assertOk();
    }

    /** Informe de pruebas #1: «Todos» no debe caer al período activo. */
    public function test_reportes_con_todos_los_periodos(): void
    {
        $esc = $this->escenario();
        $est = \App\Models\Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        foreach ([[$esc['anterior'], 'OP-A', 200], [$esc['actual'], 'OP-B', 100]] as [$periodo, $op, $monto]) {
            $m = $est->matriculas()->create(['periodo_id' => $periodo->id, 'ciclo' => 1, 'estado' => 'confirmada', 'fecha_matricula' => now()]);
            $m->pagos()->create(['estudiante_id' => $est->id, 'periodo_id' => $periodo->id, 'tipo' => 'matricula', 'monto' => $monto, 'fecha_pago' => now(), 'n_operacion' => $op, 'comprobante' => 'x.pdf', 'estado' => 'confirmado']);
        }
        $tesoreria = $this->usuario(Rol::TESORERIA);

        $this->actingAs($tesoreria)->get('/reportes/ingresos')->assertViewHas('ingresos', fn ($i) => $i['total'] === 100.0);
        $this->get('/reportes/ingresos?periodo_id=')->assertViewHas('ingresos', fn ($i) => $i['total'] === 300.0);
        $this->get('/reportes/ingresos?periodo_id='.$esc['anterior']->id)->assertViewHas('ingresos', fn ($i) => $i['total'] === 200.0);

        $secretaria = $this->usuario(Rol::SECRETARIA);
        $this->actingAs($secretaria)->get('/reportes/matriculas')->assertViewHas('matriculas', fn ($m) => $m->count() === 1);
        $this->get('/reportes/matriculas?periodo_id=&programa_id=')->assertViewHas('matriculas', fn ($m) => $m->count() === 2);
        // Los enlaces de exportación conservan «Todos» (no vuelven al período activo)
        $this->get('/reportes/matriculas?periodo_id=')->assertSee('matriculas/excel?periodo_id=', false)->assertSee('matriculas?periodo_id=&amp;formato=pdf', false);
    }

    /** Informe de pruebas #3: no se elimina el período activo ni uno con matrículas. */
    public function test_no_se_elimina_periodo_activo_ni_con_matriculas(): void
    {
        $esc = $this->escenario();
        $admin = $this->usuario(Rol::ADMIN);
        $this->actingAs($admin)->delete("/periodos/{$esc['actual']->id}")->assertSessionHas('error');
        $est = \App\Models\Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $est->matriculas()->create(['periodo_id' => $esc['anterior']->id, 'ciclo' => 1, 'estado' => 'confirmada', 'fecha_matricula' => now()]);
        $this->delete("/periodos/{$esc['anterior']->id}")->assertSessionHas('error');
        $this->assertDatabaseCount('periodos', 2);
    }

    /** Informe de pruebas: cabeceras de seguridad, rutas numéricas y páginas de error en español. */
    public function test_cabeceras_de_seguridad_y_errores_en_espanol(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->usuario(Rol::ADMIN))->get('/matriculas/abc')->assertNotFound()->assertSee('Página no encontrada');
        $this->get('/no-existe')->assertNotFound()->assertSee('Volver al inicio');
    }

    /** RF-28: exportación de matriculados a CSV (Excel) con los filtros del reporte. */
    public function test_exporta_matriculados_a_csv_para_excel(): void
    {
        $esc = $this->escenario();
        $est = \App\Models\Estudiante::factory()->create(['programa_id' => $esc['programa']->id, 'dni' => '01234567', 'apellidos' => '=HYPERLINK("x")', 'nombres' => 'Ñusta']);
        foreach ([$esc['anterior'], $esc['actual']] as $periodo) {
            $m = $est->matriculas()->create(['periodo_id' => $periodo->id, 'ciclo' => 1, 'estado' => 'confirmada', 'fecha_matricula' => now()]);
            foreach ($esc['programa']->cursosDelCiclo(1) as $curso) {
                $m->detalles()->create(['curso_id' => $curso->id, 'tipo' => 'regular']);
            }
            $m->pagos()->create(['estudiante_id' => $est->id, 'periodo_id' => $periodo->id, 'tipo' => 'matricula', 'monto' => 100, 'fecha_pago' => now(), 'n_operacion' => 'OP-'.$periodo->id, 'comprobante' => 'x.pdf', 'estado' => 'confirmado']);
        }
        $secretaria = $this->usuario(Rol::SECRETARIA);

        // Sin filtro de período en la URL: solo el período activo
        $csv = $this->actingAs($secretaria)->get('/reportes/matriculas/excel')
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $filas = array_map('str_getcsv', explode("\n", trim(substr($csv, 3))));
        $this->assertSame('DNI', $filas[0][0]);
        $this->assertCount(2, $filas); // cabecera + 1 matrícula
        $this->assertSame('="01234567"', $filas[1][0]);            // conserva el cero inicial
        $this->assertSame("'=HYPERLINK(\"x\")", $filas[1][1]);     // no se ejecuta como fórmula
        $this->assertSame('Ñusta', $filas[1][2]);
        $this->assertSame('100.00', end($filas[1]));

        // «Todos» los períodos
        $csv = $this->get('/reportes/matriculas/excel?periodo_id=')->streamedContent();
        $this->assertCount(3, explode("\n", trim($csv)));

        // Queda en la auditoría; otros roles no pueden; filtros inválidos se rechazan
        $this->assertDatabaseHas('auditoria', ['accion' => 'exportar_matriculas']);
        $this->get('/reportes/matriculas/excel?estado=inventado')->assertSessionHasErrors('estado');
        $this->actingAs($this->usuario(Rol::TESORERIA))->get('/reportes/matriculas/excel')->assertForbidden();
    }
}
