<?php

namespace Tests\Feature;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Models\Estudiante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Hallazgos A3, M1 y M2: corregir errores del personal sin tocar la base de datos a mano. */
class CorreccionesTest extends TestCase
{
    use RefreshDatabase;

    private function conVoucher(): array
    {
        Storage::fake('local');
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $this->actingAs($est->user)->post('/matriculas');
        $m = $est->matriculas()->firstOrFail();
        $this->post('/pagos', ['matricula_id' => $m->id, 'n_operacion' => 'OP-1', 'comprobante' => UploadedFile::fake()->create('v.pdf', 50, 'application/pdf')]);

        return [$esc, $est, $m, $m->pagos()->firstOrFail()];
    }

    public function test_el_administrador_reabre_una_matricula_anulada_por_error(): void
    {
        [, $est, $m, $pago] = $this->conVoucher();
        $this->actingAs($this->usuario(Rol::TESORERIA))->patch("/pagos/{$pago->id}/confirmar");
        $this->actingAs($this->usuario(Rol::SECRETARIA))->patch("/matriculas/{$m->id}/anular", ['motivo' => 'Error']);
        $this->assertSame(EstadoMatricula::ANULADA, $m->refresh()->estado);

        // Secretaría no puede reabrir; el Administrador sí, y como ya estaba pagada vuelve a «pagada».
        $this->patch("/matriculas/{$m->id}/reabrir", ['motivo' => 'Anulada por error'])->assertForbidden();
        $this->actingAs($this->usuario(Rol::ADMIN))->patch("/matriculas/{$m->id}/reabrir", ['motivo' => 'Anulada por error'])->assertSessionHas('success');
        $this->assertSame(EstadoMatricula::PAGADA, $m->refresh()->estado);
        $this->assertDatabaseHas('auditoria', ['accion' => 'reabrir_matricula', 'detalle' => 'Anulada por error']);
    }

    public function test_tesoreria_reabre_un_pago_rechazado_por_error(): void
    {
        [, , $m, $pago] = $this->conVoucher();
        $tesoreria = $this->usuario(Rol::TESORERIA);
        $this->actingAs($tesoreria)->patch("/pagos/{$pago->id}/rechazar", ['motivo' => 'ilegible']);

        $this->patch("/pagos/{$pago->id}/reabrir", ['motivo' => 'Me equivoqué'])->assertSessionHas('success');
        $this->assertSame(EstadoPago::PENDIENTE, $pago->refresh()->estado);
        $this->patch("/pagos/{$pago->id}/confirmar")->assertSessionHas('success');
        $this->assertSame(EstadoMatricula::PAGADA, $m->refresh()->estado);
        $this->patch("/pagos/{$pago->id}/reabrir", ['motivo' => 'x'])->assertSessionHas('error'); // ya no está rechazado
    }

    public function test_no_se_confirma_la_matricula_de_un_estudiante_retirado_despues(): void
    {
        [, $est, $m, $pago] = $this->conVoucher();
        $this->actingAs($this->usuario(Rol::TESORERIA))->patch("/pagos/{$pago->id}/confirmar");
        $est->update(['estado' => EstadoEstudiante::RETIRADO]); // notas cargadas tarde (RB-11)

        $this->actingAs($this->usuario(Rol::SECRETARIA))->patch("/matriculas/{$m->id}/confirmar")->assertSessionHas('error');
        $this->assertSame(EstadoMatricula::PAGADA, $m->refresh()->estado);
    }

    public function test_un_periodo_cerrado_no_se_reactiva(): void
    {
        $esc = $this->escenario();
        $admin = $this->usuario(Rol::ADMIN);
        $this->actingAs($admin)->patch("/periodos/{$esc['actual']->id}/cerrar");

        $this->patch("/periodos/{$esc['actual']->id}/activar")->assertSessionHas('error');
        $this->assertSame('cerrado', $esc['actual']->refresh()->estado->value);
    }
}
