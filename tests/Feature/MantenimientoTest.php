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
}
