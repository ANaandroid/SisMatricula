<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\AvisoEstudiante;
use App\Models\Estudiante;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** RF-24: avisos por correo al estudiante. */
class CorreosTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_solo_correo_cuando_tesoreria_termina_de_revisar_el_voucher(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$est, $m] = $this->matriculaConPagos(['matricula' => 100, 'ficha_notas' => 1]);
        $tesoreria = User::factory()->rol(Rol::TESORERIA)->create();

        [$p1, $p2] = $m->pagos()->get()->all();
        $this->actingAs($tesoreria)->patch("/pagos/{$p1->id}/confirmar");
        Mail::assertNothingSent(); // aún queda un concepto del mismo voucher

        $this->patch("/pagos/{$p2->id}/confirmar");
        Mail::assertSent(AvisoEstudiante::class, 1);
        Mail::assertSent(AvisoEstudiante::class, fn ($mail) => $mail->hasTo($est->user->email) && $mail->asunto === 'Pago confirmado');
    }

    public function test_correo_de_rechazo_incluye_el_motivo(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$est, $m] = $this->matriculaConPagos(['matricula' => 100]);
        $pago = $m->pagos()->firstOrFail();

        $this->actingAs(User::factory()->rol(Rol::TESORERIA)->create())->patch("/pagos/{$pago->id}/rechazar", ['motivo' => 'Monto incompleto']);
        Mail::assertSent(AvisoEstudiante::class, fn ($mail) => $mail->asunto === 'Pago rechazado' && str_contains($mail->nota, 'Monto incompleto'));
    }

    public function test_correo_al_confirmar_y_observar_la_matricula(): void
    {
        Mail::fake();
        [$est, $m] = $this->matriculaConPagos([]);
        $m->update(['estado' => 'pagada']);
        $secretaria = User::factory()->rol(Rol::SECRETARIA)->create();

        $this->actingAs($secretaria)->patch("/matriculas/{$m->id}/observar", ["motivo" => "DNI ilegible"])->assertSessionHas("success");
        Mail::assertSent(AvisoEstudiante::class, fn ($mail) => $mail->asunto === 'Matrícula observada');

        $m->refresh()->update(['estado' => 'pagada']);
        $this->patch("/matriculas/{$m->id}/confirmar")->assertSessionHas('success');
        Mail::assertSent(AvisoEstudiante::class, fn ($mail) => $mail->asunto === 'Matrícula confirmada');
    }

    public function test_si_el_correo_falla_la_operacion_igual_se_guarda(): void
    {
        Storage::fake('local');
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);
        [$est, $m] = $this->matriculaConPagos(['matricula' => 100]);
        $pago = $m->pagos()->firstOrFail();

        $this->actingAs(User::factory()->rol(Rol::TESORERIA)->create())->patch("/pagos/{$pago->id}/confirmar")->assertSessionHas('success');
        $this->assertSame('confirmado', $pago->refresh()->estado->value);
    }

    /** @param array<string, float> $pagos tipo => monto */
    private function matriculaConPagos(array $pagos): array
    {
        $periodo = Periodo::factory()->create();
        $est = Estudiante::factory()->create(['programa_id' => Programa::factory()->create()->id]);
        $m = $est->matriculas()->create(['periodo_id' => $periodo->id, 'ciclo' => 1, 'estado' => 'pendiente', 'fecha_matricula' => now()]);
        foreach ($pagos as $tipo => $monto) {
            $m->pagos()->create(['estudiante_id' => $est->id, 'periodo_id' => $periodo->id, 'tipo' => $tipo, 'monto' => $monto,
                'fecha_pago' => now(), 'n_operacion' => '555', 'comprobante' => 'vouchers/x.jpg', 'estado' => 'pendiente']);
        }

        return [$est, $m];
    }
}
