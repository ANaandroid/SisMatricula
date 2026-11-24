<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Estudiante;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** RF-25: asistente virtual (Gemini) — solo lectura y solo datos del estudiante de la sesión. */
class AsistenteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'clave-de-prueba', 'services.gemini.modelos' => ['gemini-test', 'gemini-respaldo']]);
    }

    public function test_responde_con_los_datos_del_estudiante_y_sin_datos_sensibles(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Debe pagar **S/ 100.00**.']]]]]])]);
        Periodo::factory()->create();
        $yo = Estudiante::factory()->create(['programa_id' => Programa::factory()->create()->id]);
        $otro = Estudiante::factory()->create(['programa_id' => $yo->programa_id]);

        $this->actingAs($yo->user)->get('/asistente')->assertOk()->assertSee('Asistente virtual');
        $this->postJson('/asistente', ['pregunta' => '¿Cuánto pago?'])->assertOk()->assertJson(['respuesta' => 'Debe pagar **S/ 100.00**.']);

        Http::assertSent(function (Request $r) use ($yo, $otro) {
            $sistema = $r['systemInstruction']['parts'][0]['text'];

            return str_contains($r->url(), 'models/gemini-test:generateContent')
                && $r->hasHeader('x-goog-api-key', 'clave-de-prueba')
                && str_contains($sistema, $yo->nombres)
                && ! str_contains($sistema, $yo->dni)               // sin DNI
                && ! str_contains($sistema, $yo->user->email)       // sin correo
                && ! str_contains($sistema, $otro->apellidos)       // nada de otro alumno
                && $r['contents'][0]['parts'][0]['text'] === '¿Cuánto pago?';
        });

        // La segunda pregunta lleva el historial de la conversación
        $this->postJson('/asistente', ['pregunta' => '¿Y la repitencia?'])->assertOk();
        Http::assertSent(fn (Request $r) => count($r['contents']) === 3);
    }

    public function test_error_de_gemini_devuelve_mensaje_amable(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['code' => 401]], 401)]);
        $est = Estudiante::factory()->create(['programa_id' => Programa::factory()->create()->id]);

        $this->actingAs($est->user)->postJson('/asistente', ['pregunta' => 'Hola'])
            ->assertStatus(503)->assertJsonPath('error', 'El asistente no está disponible en este momento. Intente de nuevo en unos minutos.');
    }

    public function test_si_un_modelo_agota_su_cupo_usa_el_siguiente(): void
    {
        Http::fake([
            '*/models/gemini-test:*' => Http::response(['error' => ['code' => 429]], 429),
            '*/models/gemini-respaldo:*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'respuesta de respaldo']]]]]]),
        ]);
        $est = Estudiante::factory()->create(['programa_id' => Programa::factory()->create()->id]);

        $this->actingAs($est->user)->postJson('/asistente', ['pregunta' => 'Hola'])->assertOk()->assertJson(['respuesta' => 'respuesta de respaldo']);
        Http::assertSentCount(2);
    }

    public function test_limite_diario_de_preguntas(): void
    {
        config(['services.gemini.limite_diario' => 1]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]])]);
        $est = Estudiante::factory()->create(['programa_id' => Programa::factory()->create()->id]);

        $this->actingAs($est->user)->postJson('/asistente', ['pregunta' => 'Hola'])->assertOk();
        $this->postJson('/asistente', ['pregunta' => 'Hola de nuevo'])->assertStatus(503);
        Http::assertSentCount(1);
    }

    public function test_solo_estudiantes_usan_el_asistente(): void
    {
        $this->actingAs(User::factory()->rol(Rol::TESORERIA)->create())->get('/asistente')->assertForbidden();
        $this->postJson('/asistente', ['pregunta' => 'Hola'])->assertForbidden();
    }
}
