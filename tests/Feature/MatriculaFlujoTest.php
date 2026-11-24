<?php

namespace Tests\Feature;

use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Models\Estudiante;
use App\Models\FichaNota;
use App\Models\Matricula;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** CP-07 a CP-12 y CP-16: flujo transaccional completo (CU-07, CU-10, CU-11, CU-12, CU-13). */
class MatriculaFlujoTest extends TestCase
{
    use RefreshDatabase;

    public function test_flujo_completo_de_un_estudiante_regular(): void
    {
        Storage::fake('local');
        $esc = $this->escenario();
        $est = $this->regular($esc, [15, 11, 16]); // un curso desaprobado
        $desaprobado = $esc['programa']->cursosDelCiclo(1)->values()[1];

        // 1. Preparar: cursos del ciclo 2 y ficha de notas generada (RF-08, RF-09)
        $this->actingAs($est->user)->get('/matriculas/create')
            ->assertOk()->assertSee('Cursos del ciclo 2')->assertSee($desaprobado->nombre);
        $this->assertDatabaseHas('fichas_notas', ['estudiante_id' => $est->id, 'periodo_id' => $esc['anterior']->id]);

        // 2. Registrar matrícula con un curso de repitencia (RF-10)
        $this->post('/matriculas', ['cursos_repitencia' => [$desaprobado->id]])->assertRedirect();
        $matricula = Matricula::where('estudiante_id', $est->id)->where('periodo_id', $esc['actual']->id)->firstOrFail();
        $this->assertSame(EstadoMatricula::PENDIENTE, $matricula->estado);
        $this->assertSame(4, $matricula->detalles()->count()); // 3 regulares + 1 repitencia

        // 3. Registrar pago con voucher (RF-11): ficha S/ 1.00 + matrícula S/ 100.00
        //    + repitencia según créditos (3 créditos × S/ 10.00 = S/ 30.00)
        config(['matriculas.montos.repitencia_por_credito' => 10.0]);
        $this->post("/pagos", ['matricula_id' => $matricula->id, 
            'n_operacion' => 'OP-778899',
            'comprobante' => UploadedFile::fake()->create('voucher.pdf', 120, 'application/pdf'),
        ])->assertRedirect();
        $this->assertSame(['1.00', '30.00', '100.00'], $matricula->pagos()->orderBy('monto')->pluck('monto')->all());

        // 4. Tesorería confirma los tres pagos → matrícula pagada (RF-12, RB-05)
        $tesoreria = $this->usuario(Rol::TESORERIA);
        foreach ($matricula->pagos as $pago) {
            $this->actingAs($tesoreria)->patch("/pagos/{$pago->id}/confirmar")->assertRedirect();
        }
        $this->assertSame(EstadoMatricula::PAGADA, $matricula->refresh()->estado);

        // 5. Secretaría confirma (RF-17) y el estudiante descarga su ficha PDF (RF-13)
        $this->actingAs($this->usuario(Rol::SECRETARIA))->patch("/matriculas/{$matricula->id}/confirmar")->assertRedirect();
        $this->assertSame(EstadoMatricula::CONFIRMADA, $matricula->refresh()->estado);
        $this->actingAs($est->user)->get("/matriculas/{$matricula->id}/ficha")
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseHas('auditoria', ['accion' => 'confirmar_matricula', 'entidad_id' => $matricula->id]);
    }

    public function test_ingresante_no_genera_ficha_ni_paga_ficha_de_notas(): void
    {
        Storage::fake('local');
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id, 'ciclo_actual' => 1]);

        $this->actingAs($est->user)->get('/matriculas/create')->assertOk()->assertSee('no requiere ficha de notas');
        $this->post('/matriculas')->assertRedirect();
        $matricula = $est->matriculas()->firstOrFail();
        $this->post("/pagos", ['matricula_id' => $matricula->id, 'n_operacion' => 'OP-1', 'comprobante' => UploadedFile::fake()->create('v.png', 80, 'image/jpeg')]);

        $this->assertSame(0, FichaNota::count());
        $this->assertSame(['matricula'], $matricula->pagos()->pluck('tipo')->map->value->all());
    }

    public function test_no_se_matricula_fuera_de_fechas(): void
    {
        $esc = $this->escenario();
        $esc['actual']->update(['fecha_fin_matricula' => now()->subDay(), 'fecha_inicio_matricula' => now()->subDays(10)]);
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);

        $this->actingAs($est->user)->get('/matriculas/create')->assertRedirect('/dashboard')->assertSessionHas('error');
    }

    public function test_solo_se_eligen_como_repitencia_cursos_desaprobados(): void
    {
        $esc = $this->escenario();
        $est = $this->regular($esc);
        $aprobado = $esc['programa']->cursosDelCiclo(1)->first();

        $this->actingAs($est->user)->post('/matriculas', ['cursos_repitencia' => [$aprobado->id]])->assertSessionHas('error');
        $this->assertSame(0, Matricula::where('periodo_id', $esc['actual']->id)->count());
    }

    public function test_secretaria_no_confirma_matricula_sin_pago_confirmado(): void
    {
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $m = $est->matriculas()->create(['periodo_id' => $esc['actual']->id, 'ciclo' => 1, 'estado' => 'pendiente', 'fecha_matricula' => now()]);

        $this->actingAs($this->usuario(Rol::SECRETARIA))->patch("/matriculas/{$m->id}/confirmar")->assertSessionHas('error');
        $this->assertSame(EstadoMatricula::PENDIENTE, $m->refresh()->estado);
    }

    public function test_solo_el_administrador_anula_una_matricula_confirmada(): void
    {
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $m = $est->matriculas()->create(['periodo_id' => $esc['actual']->id, 'ciclo' => 1, 'estado' => 'confirmada', 'fecha_matricula' => now()]);

        $this->actingAs($this->usuario(Rol::SECRETARIA))->patch("/matriculas/{$m->id}/anular", ['motivo' => 'Error'])->assertSessionHas('error');
        $this->actingAs($this->usuario(Rol::ADMIN))->patch("/matriculas/{$m->id}/anular", ['motivo' => 'Duplicada'])->assertSessionHas('success');
        $this->assertSame(EstadoMatricula::ANULADA, $m->refresh()->estado);
    }

    public function test_pago_rechazado_permite_registrar_un_nuevo_voucher(): void
    {
        Storage::fake('local');
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $this->actingAs($est->user)->post('/matriculas');
        $m = $est->matriculas()->firstOrFail();
        $this->post("/pagos", ['matricula_id' => $m->id, 'n_operacion' => 'OP-1', 'comprobante' => UploadedFile::fake()->create('v.jpg', 80, 'image/jpeg')]);
        $pago = $m->pagos()->firstOrFail();

        $this->actingAs($this->usuario(Rol::TESORERIA))->patch("/pagos/{$pago->id}/rechazar", ['motivo' => 'Voucher ilegible'])->assertSessionHas('success');
        $this->assertSame(EstadoPago::RECHAZADO, $pago->refresh()->estado);

        $this->actingAs($est->user)->post("/pagos", ['matricula_id' => $m->id, 'n_operacion' => 'OP-2', 'comprobante' => UploadedFile::fake()->create('v2.jpg', 80, 'image/jpeg')])->assertSessionHas('success');
        $this->assertSame(2, $m->pagos()->count());
    }

    /** RB-16 / RF-21: revisar antes de crear y modificar la repitencia sin pago registrado. */
    public function test_revisar_no_crea_matricula_y_se_puede_modificar_la_repitencia(): void
    {
        $esc = $this->escenario();
        $est = $this->regular($esc, [15, 11, 16]);
        $desaprobado = $esc['programa']->cursosDelCiclo(1)->values()[1];

        $this->actingAs($est->user)->post('/matriculas/revisar', ['cursos_repitencia' => [$desaprobado->id]])
            ->assertOk()->assertSee('Revise su matrícula')->assertSee($desaprobado->nombre);
        $this->assertSame(0, Matricula::where('periodo_id', $esc['actual']->id)->count());

        $this->post('/matriculas')->assertRedirect(); // se confirmó sin repitencia por error
        $m = $est->matriculas()->where('periodo_id', $esc['actual']->id)->firstOrFail();
        $this->get("/matriculas/{$m->id}")->assertSee('Modificar cursos');
        $this->put("/matriculas/{$m->id}", ['cursos_repitencia' => [$desaprobado->id]])->assertRedirect("/pagos/create/{$m->id}");

        $this->assertSame(1, $m->detalles()->where('tipo', 'repitencia')->count());
        $this->assertDatabaseHas('auditoria', ['accion' => 'modificar_matricula', 'entidad_id' => $m->id]);
    }

    /** RB-16: retirar el pago en verificación y luego modificar; no si Tesorería ya confirmó. */
    public function test_retirar_pago_pendiente_y_bloqueo_tras_confirmacion_de_tesoreria(): void
    {
        Storage::fake('local');
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $this->actingAs($est->user)->post('/matriculas');
        $m = $est->matriculas()->firstOrFail();
        $this->post('/pagos', ['matricula_id' => $m->id, 'n_operacion' => 'OP-1', 'comprobante' => UploadedFile::fake()->create('v.jpg', 80, 'image/jpeg')]);
        $ruta = $m->pagos()->firstOrFail()->comprobante;

        // Con pago en verificación no se modifica directamente
        $this->put("/matriculas/{$m->id}", [])->assertSessionHas('error');

        $this->delete("/matriculas/{$m->id}/pagos")->assertSessionHas('success');
        $this->assertSame(0, $m->pagos()->count());
        Storage::disk('local')->assertMissing($ruta);
        $this->assertDatabaseHas('auditoria', ['accion' => 'retirar_pago']);
        $this->get("/matriculas/{$m->id}/editar")->assertOk();

        // Tesorería confirma un nuevo pago → ya no se retira ni se modifica
        $this->post('/pagos', ['matricula_id' => $m->id, 'n_operacion' => 'OP-2', 'comprobante' => UploadedFile::fake()->create('v2.jpg', 80, 'image/jpeg')]);
        $pago = $m->pagos()->firstOrFail();
        $this->actingAs($this->usuario(Rol::TESORERIA))->patch("/pagos/{$pago->id}/confirmar");
        $this->actingAs($est->user)->delete("/matriculas/{$m->id}/pagos")->assertSessionHas('error');
        $this->get("/matriculas/{$m->id}/editar")->assertRedirect("/matriculas/{$m->id}");
        $this->assertSame(1, $m->pagos()->count());
    }

    public function test_otro_estudiante_no_modifica_ni_retira_pagos_ajenos(): void
    {
        $esc = $this->escenario();
        $duenio = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $otro = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $this->actingAs($duenio->user)->post('/matriculas');
        $m = $duenio->matriculas()->firstOrFail();

        $this->actingAs($otro->user)->get("/matriculas/{$m->id}/editar")->assertForbidden();
        $this->put("/matriculas/{$m->id}", [])->assertForbidden();
        $this->delete("/matriculas/{$m->id}/pagos")->assertForbidden();
    }

    /** RF-23: el QR de la ficha lleva a una página pública que confirma su autenticidad. */
    public function test_verificacion_publica_de_la_ficha(): void
    {
        $esc = $this->escenario();
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $m = $est->matriculas()->create(['periodo_id' => $esc['actual']->id, 'ciclo' => 1, 'estado' => 'confirmada', 'fecha_matricula' => now()]);
        $codigo = \App\Services\MatriculaService::codigoVerificacion($m);

        $this->get("/verificar/{$codigo}")->assertOk()->assertSee('Ficha auténtica')->assertSee($est->apellidos)->assertDontSee($est->dni);
        $falso = substr($codigo, 0, -1).(str_ends_with($codigo, 'A') ? 'B' : 'A');
        $this->get("/verificar/{$falso}")->assertOk()->assertSee('Código no válido');

        $m->update(['estado' => 'anulada']);
        $this->get("/verificar/{$codigo}")->assertSee('no está confirmada');
    }

    public function test_voucher_de_otro_estudiante_es_privado(): void
    {
        Storage::fake('local');
        $esc = $this->escenario();
        $duenio = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $otro = Estudiante::factory()->create(['programa_id' => $esc['programa']->id]);
        $this->actingAs($duenio->user)->post('/matriculas');
        $m = $duenio->matriculas()->firstOrFail();
        $this->post("/pagos", ['matricula_id' => $m->id, 'n_operacion' => 'OP-1', 'comprobante' => UploadedFile::fake()->create('v.jpg', 80, 'image/jpeg')]);
        $pago = $m->pagos()->firstOrFail();

        $this->actingAs($otro->user)->get("/pagos/{$pago->id}/comprobante")->assertForbidden();
        $this->actingAs($duenio->user)->get("/pagos/{$pago->id}/comprobante")->assertOk();
    }
}
