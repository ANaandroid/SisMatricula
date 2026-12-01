<?php

namespace Tests\Feature;

use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Models\Estudiante;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Mejoras de seguridad y robustez de la versión 1.3. */
class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function matriculaConVoucher(): array
    {
        Storage::fake('local');
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $this->actingAs($est->user)->post('/matriculas');
        $m = $est->matriculas()->firstOrFail();
        $this->post('/pagos', ['matricula_id' => $m->id, 'n_operacion' => 'OP-55', 'comprobante' => UploadedFile::fake()->create('v.pdf', 50, 'application/pdf')]);

        return [$est, $m, $m->pagos()->firstOrFail()];
    }

    public function test_un_pago_no_se_procesa_dos_veces(): void
    {
        [, $m, $pago] = $this->matriculaConVoucher();
        $tesoreria = $this->usuario(Rol::TESORERIA);

        $this->actingAs($tesoreria)->patch("/pagos/{$pago->id}/confirmar")->assertSessionHas('success');
        $this->patch("/pagos/{$pago->id}/confirmar")->assertSessionHas('error', 'El pago ya fue procesado.');
        $this->patch("/pagos/{$pago->id}/rechazar", ['motivo' => 'x'])->assertSessionHas('error');

        $this->assertSame(EstadoPago::CONFIRMADO, $pago->refresh()->estado);
        $this->assertSame(EstadoMatricula::PAGADA, $m->refresh()->estado);
        $this->assertSame(1, DB::table('auditoria')->where('accion', 'confirmar_pago')->count());
    }

    public function test_tesoreria_no_confirma_un_comprobante_que_el_estudiante_quito(): void
    {
        [$est, $m, $pago] = $this->matriculaConVoucher();
        $this->actingAs($est->user)->delete("/matriculas/{$m->id}/pagos")->assertSessionHas('success');

        $this->actingAs($this->usuario(Rol::TESORERIA))->patch("/pagos/{$pago->id}/confirmar")->assertNotFound();
        $this->assertSame(EstadoMatricula::PENDIENTE, $m->refresh()->estado);
    }

    public function test_si_falla_el_registro_del_pago_no_queda_el_voucher_guardado(): void
    {
        [$est, $m] = $this->matriculaConVoucher();
        $antes = count(Storage::disk('local')->allFiles());

        // Segundo voucher con todos los conceptos ya en verificación: se rechaza y el archivo se borra.
        $this->actingAs($est->user)->post('/pagos', ['matricula_id' => $m->id, 'n_operacion' => 'OP-99', 'comprobante' => UploadedFile::fake()->create('v2.pdf', 50, 'application/pdf')])
            ->assertSessionHas('error');
        $this->assertCount($antes, Storage::disk('local')->allFiles());
    }

    public function test_no_se_confirma_el_pago_de_una_matricula_anulada(): void
    {
        [, $m, $pago] = $this->matriculaConVoucher();
        $this->actingAs($this->usuario(Rol::SECRETARIA))->patch("/matriculas/{$m->id}/anular", ['motivo' => 'Duplicada']);

        $this->actingAs($this->usuario(Rol::TESORERIA))->patch("/pagos/{$pago->id}/confirmar")->assertSessionHas('error');
        $this->assertSame(EstadoPago::PENDIENTE, $pago->refresh()->estado);
        $this->patch("/pagos/{$pago->id}/rechazar", ['motivo' => 'Matrícula anulada'])->assertSessionHas('success');
    }

    public function test_secretaria_no_confirma_dos_veces(): void
    {
        [, $m, $pago] = $this->matriculaConVoucher();
        $this->actingAs($this->usuario(Rol::TESORERIA))->patch("/pagos/{$pago->id}/confirmar");
        $secretaria = $this->usuario(Rol::SECRETARIA);

        $this->actingAs($secretaria)->patch("/matriculas/{$m->id}/confirmar")->assertSessionHas('success');
        $this->patch("/matriculas/{$m->id}/confirmar")->assertSessionHas('error');
        $this->assertSame(1, DB::table('auditoria')->where('accion', 'confirmar_matricula')->count());
    }

    public function test_el_personal_no_registra_pagos_en_nombre_del_estudiante(): void
    {
        [, $m] = $this->matriculaConVoucher();
        $otro = Estudiante::factory()->create(['programa_id' => $m->estudiante->programa_id]);

        $this->actingAs($otro->user)->get("/pagos/create/{$m->id}")->assertForbidden();
        $this->actingAs($otro->user)->patch("/matriculas/{$m->id}/subsanar")->assertForbidden();
    }

    public function test_ficha_de_notas_solo_para_su_estudiante_y_el_personal(): void
    {
        $esc = $this->escenario();
        $est = $this->regular($esc);
        $this->actingAs($est->user)->get('/matriculas/create');
        $ficha = $est->fichasNotas()->firstOrFail();
        $otro = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);

        $this->actingAs($otro->user)->get("/fichas-notas/{$ficha->id}")->assertForbidden();
        $this->actingAs($est->user)->get("/fichas-notas/{$ficha->id}")->assertOk();
        $this->actingAs($this->usuario(Rol::SECRETARIA))->get("/fichas-notas/{$ficha->id}")->assertOk();
    }

    public function test_contrasenas_debiles_se_rechazan_en_todas_las_altas(): void
    {
        $admin = $this->usuario(Rol::ADMIN);
        $this->actingAs($admin)->post('/usuarios', [
            'name' => 'Nuevo', 'email' => 'nuevo@iestp.edu.pe', 'role' => 'tesoreria', 'estado' => 1,
            'password' => 'solotexto', 'password_confirmation' => 'solotexto',
        ])->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'nuevo@iestp.edu.pe']);
    }

    public function test_cambiar_la_contrasena_cierra_las_otras_sesiones(): void
    {
        config(['session.driver' => 'database']);
        $u = User::factory()->create(['password' => 'Antigua123']);
        DB::table('sessions')->insert(['id' => 'sesion-en-otra-pc', 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($u)->put('/perfil/password', ['password_actual' => 'Antigua123', 'password' => 'Nueva2026x', 'password_confirmation' => 'Nueva2026x'])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-en-otra-pc']);
    }

    public function test_reportes_suman_en_la_base_de_datos(): void
    {
        [, $m, $pago] = $this->matriculaConVoucher();
        $this->actingAs($this->usuario(Rol::TESORERIA))->patch("/pagos/{$pago->id}/confirmar");
        Pago::create(['estudiante_id' => $m->estudiante_id, 'periodo_id' => $m->periodo_id, 'matricula_id' => $m->id, 'tipo' => 'repitencia',
            'monto' => 30, 'fecha_pago' => now(), 'n_operacion' => 'R-1', 'comprobante' => 'x', 'estado' => 'rechazado']);

        $this->actingAs($this->usuario(Rol::ADMIN))->get('/reportes/ingresos')->assertOk()
            ->assertViewHas('ingresos', fn ($i) => $i['cantidad'] === 1 && $i['total'] === 100.0
                && $i['porTipo']->all() === ['Derecho de matrícula' => 100.0]
                && $i['porPrograma']->all() === [$m->estudiante->programa->nombre => 100.0]);
        $this->get('/reportes/matriculas')->assertOk()
            ->assertViewHas('resumen', fn ($r) => $r->all() === ['Pagada' => 1]);
        $this->get('/dashboard')->assertViewHas('totales', fn ($t) => $t['matriculas'] === 1 && $t['por_confirmar'] === 1 && $t['confirmadas'] === 0);
    }
}
