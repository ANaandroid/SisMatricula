<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\Pago;
use App\Models\Periodo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A5 (Ley 29733): aviso de privacidad y plazo de conservación de los vouchers. */
class PrivacidadTest extends TestCase
{
    use RefreshDatabase;

    public function test_aviso_de_privacidad_publico_y_enlazado_desde_el_login(): void
    {
        $this->get('/privacidad')->assertOk()->assertSee('Ley N.° 29733', false)->assertSee('Google LLC (Gemini)');
        $this->get('/login')->assertSee(route('privacidad'));
    }

    public function test_se_purgan_solo_los_vouchers_vencidos(): void
    {
        Storage::fake('local');
        config(['matriculas.conservar_vouchers_anios' => 5]);
        $viejo = Periodo::factory()->create(['nombre' => '2019-1', 'estado' => 'cerrado', 'fecha_inicio' => '2019-03-01', 'fecha_fin' => '2019-07-31']);
        $reciente = Periodo::factory()->create(['nombre' => '2026-1', 'estado' => 'cerrado']);
        $est = Estudiante::factory()->create();
        foreach (['vouchers/viejo.pdf' => $viejo, 'vouchers/reciente.pdf' => $reciente] as $ruta => $p) {
            Storage::disk('local')->put($ruta, 'x');
            Pago::create(['estudiante_id' => $est->id, 'periodo_id' => $p->id, 'tipo' => 'matricula', 'monto' => 100,
                'fecha_pago' => now(), 'n_operacion' => $ruta, 'comprobante' => $ruta, 'estado' => 'confirmado']);
        }

        $this->artisan('privacidad:purgar-vouchers --simular')->expectsOutputToContain('1 voucher(s)')->assertSuccessful();
        Storage::disk('local')->assertExists('vouchers/viejo.pdf');

        $this->artisan('privacidad:purgar-vouchers')->assertSuccessful();
        Storage::disk('local')->assertMissing('vouchers/viejo.pdf');
        Storage::disk('local')->assertExists('vouchers/reciente.pdf');
        $this->assertSame(2, Pago::count()); // los pagos (montos y estados) se conservan
    }
}
