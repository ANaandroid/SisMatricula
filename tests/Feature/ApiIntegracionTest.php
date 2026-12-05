<?php

namespace Tests\Feature;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoPeriodo;
use App\Enums\OrigenNota;
use App\Enums\Rol;
use App\Models\ActaRecibida;
use App\Models\Auditoria;
use App\Models\ClienteApi;
use App\Models\Estudiante;
use App\Models\Nota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-29 (catálogos y matriculados por API) y RF-30 (actas de notas del Sistema Académico). */
class ApiIntegracionTest extends TestCase
{
    use RefreshDatabase;

    private function token(array $habilidades = ClienteApi::HABILIDADES, string $nombre = 'Sistema Académico'): string
    {
        return ClienteApi::firstOrCreate(['nombre' => $nombre])->createToken('pruebas', $habilidades)->plainTextToken;
    }

    /** Estudiante de ciclo 2 con matrícula confirmada en el período activo (cursos del ciclo 2). */
    private function matriculado(array $esc, array $notasCiclo1 = [15, 15, 15], string $estado = 'confirmada'): Estudiante
    {
        $est = $this->regular($esc, $notasCiclo1);
        $m = $est->matriculas()->create(['periodo_id' => $esc['actual']->id, 'ciclo' => 2, 'estado' => $estado, 'fecha_matricula' => now()]);
        foreach ($esc['programa']->cursosDelCiclo(2) as $curso) {
            $m->detalles()->create(['curso_id' => $curso->id, 'tipo' => 'regular']);
        }

        return $est->refresh();
    }

    private function acta(array $esc, array $notas, string $codigo = 'ACTA-2026-0001'): array
    {
        return [
            'codigo' => $codigo,
            'periodo_id' => $esc['actual']->id,
            'curso_id' => $esc['programa']->cursosDelCiclo(2)->first()->id,
            'tipo' => 'regular',
            'notas' => $notas,
        ];
    }

    public function test_sin_token_responde_401_en_json(): void
    {
        $this->getJson('/api/v1/programas')->assertUnauthorized();
        $this->get('/api/v1/programas')->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
    }

    public function test_la_sesion_web_no_sirve_para_la_api(): void
    {
        $this->actingAs($this->usuario(Rol::ADMIN))->getJson('/api/v1/programas')->assertUnauthorized();
    }

    public function test_cada_ruta_exige_su_habilidad(): void
    {
        $esc = $this->escenario();
        $soloActas = $this->token(['actas:enviar']);
        $this->withToken($soloActas)->getJson('/api/v1/cursos')->assertForbidden();

        $soloLectura = $this->token(['catalogos:leer'], 'Lector');
        $this->app['auth']->forgetGuards(); // en las pruebas el guard recuerda al cliente de la petición anterior
        $this->withToken($soloLectura)->postJson('/api/v1/actas', $this->acta($esc, [['dni' => '12345678', 'nota' => 14]]))->assertForbidden();
    }

    public function test_un_cliente_desactivado_pierde_el_acceso(): void
    {
        $token = $this->token();
        ClienteApi::query()->update(['estado' => false]);

        $this->withToken($token)->getJson('/api/v1/programas')->assertForbidden();
    }

    public function test_catalogos_y_matriculados_solo_confirmados(): void
    {
        $esc = $this->escenario();
        $confirmado = $this->matriculado($esc);
        $pendiente = $this->matriculado($esc, estado: 'pendiente');
        $token = $this->token();

        $this->withToken($token)->getJson('/api/v1/programas')->assertOk()->assertJsonFragment(['nombre' => $esc['programa']->nombre]);
        $this->withToken($token)->getJson('/api/v1/cursos?ciclo=2&programa_id='.$esc['programa']->id)->assertOk()->assertJsonCount(3, 'data');
        $this->withToken($token)->getJson('/api/v1/periodos')->assertOk()->assertJsonFragment(['nombre' => '2026-2', 'estado' => 'activo']);

        $curso = $esc['programa']->cursosDelCiclo(2)->first();
        $respuesta = $this->withToken($token)->getJson('/api/v1/periodos/'.$esc['actual']->id.'/matriculados?curso_id='.$curso->id)
            ->assertOk()->assertJsonPath('meta.total', 1);
        $respuesta->assertJsonFragment(['dni' => $confirmado->dni])->assertJsonMissing(['dni' => $pendiente->dni]);
        // Ley 29733: no se envían datos de contacto.
        $this->assertStringNotContainsString($confirmado->user->email, $respuesta->getContent());
    }

    public function test_el_acta_registra_las_notas_y_un_reenvio_no_duplica(): void
    {
        $esc = $this->escenario();
        $a = $this->matriculado($esc);
        $b = $this->matriculado($esc);
        $token = $this->token();
        $acta = $this->acta($esc, [['dni' => $a->dni, 'nota' => 15], ['dni' => $b->dni, 'nota' => 11]]);

        $this->withToken($token)->postJson('/api/v1/actas', $acta)->assertCreated()
            ->assertJsonPath('data.repetida', false)
            ->assertJsonFragment(['dni' => $b->dni, 'estado' => 'desaprobado']);

        $nota = Nota::where('estudiante_id', $a->id)->where('periodo_id', $esc['actual']->id)->firstOrFail();
        $this->assertSame(OrigenNota::ACADEMICO, $nota->origen);
        $this->assertSame('ACTA-2026-0001', $nota->acta_codigo);

        // Reenvío (p. ej. se cortó la conexión): mismo resultado, nada nuevo.
        $this->withToken($token)->postJson('/api/v1/actas', array_merge($acta, ['notas' => array_reverse($acta['notas'])]))
            ->assertOk()->assertJsonPath('data.repetida', true);
        $this->assertSame(2, Nota::where('periodo_id', $esc['actual']->id)->count());
        $this->assertSame(1, Auditoria::where('accion', 'recibir_acta')->count());
    }

    public function test_el_mismo_codigo_con_otras_notas_se_rechaza(): void
    {
        $esc = $this->escenario();
        $a = $this->matriculado($esc);
        $token = $this->token();

        $this->withToken($token)->postJson('/api/v1/actas', $this->acta($esc, [['dni' => $a->dni, 'nota' => 15]]))->assertCreated();
        $this->withToken($token)->postJson('/api/v1/actas', $this->acta($esc, [['dni' => $a->dni, 'nota' => 18]]))->assertStatus(409);

        // La corrección va en un acta rectificatoria con código nuevo.
        $this->withToken($token)->postJson('/api/v1/actas', ['tipo' => 'rectificatoria'] + $this->acta($esc, [['dni' => $a->dni, 'nota' => 18]], 'ACTA-2026-0001-R1'))
            ->assertCreated();
        $this->assertEquals(18, Nota::where('estudiante_id', $a->id)->where('periodo_id', $esc['actual']->id)->value('nota'));
    }

    public function test_una_regular_que_llega_despues_de_la_rectificatoria_no_la_pisa(): void
    {
        $esc = $this->escenario();
        $a = $this->matriculado($esc);
        $b = $this->matriculado($esc);
        $token = $this->token();
        $nota = fn ($e) => Nota::where('estudiante_id', $e->id)->where('periodo_id', $esc['actual']->id)->value('nota');

        // La rectificatoria llega primero (p. ej. la regular quedó en cola de reintentos).
        $this->withToken($token)->postJson('/api/v1/actas', ['tipo' => 'rectificatoria'] + $this->acta($esc, [['dni' => $a->dni, 'nota' => 16]], 'ACTA-2026-0001-R1'))
            ->assertCreated();

        $this->withToken($token)->postJson('/api/v1/actas', $this->acta($esc, [['dni' => $a->dni, 'nota' => 11], ['dni' => $b->dni, 'nota' => 14]]))
            ->assertStatus(409)
            ->assertJsonCount(1, 'errores')
            ->assertJsonFragment(['dni' => $a->dni, 'motivo' => 'Ya tiene la nota del acta ACTA-2026-0001-R1 (rectificatoria).']);

        $this->assertEquals(16, $nota($a));
        $this->assertNull($nota($b)); // todo o nada: tampoco se registró la de B
        $this->assertSame(0, ActaRecibida::where('codigo', 'ACTA-2026-0001')->count());

        // Una segunda rectificatoria sí corrige a la primera.
        $this->withToken($token)->postJson('/api/v1/actas', ['tipo' => 'rectificatoria'] + $this->acta($esc, [['dni' => $a->dni, 'nota' => 17]], 'ACTA-2026-0001-R2'))
            ->assertCreated();
        $this->assertEquals(17, $nota($a));
    }

    public function test_una_regular_tardia_no_pisa_la_recuperacion_pero_la_rectificatoria_si(): void
    {
        $esc = $this->escenario();
        $a = $this->matriculado($esc);
        $token = $this->token();

        $this->withToken($token)->postJson('/api/v1/actas', ['tipo' => 'recuperacion'] + $this->acta($esc, [['dni' => $a->dni, 'nota' => 13]], 'ACTA-2026-0001-REC'))
            ->assertCreated();
        $this->withToken($token)->postJson('/api/v1/actas', $this->acta($esc, [['dni' => $a->dni, 'nota' => 10]]))->assertStatus(409);
        $this->withToken($token)->postJson('/api/v1/actas', ['tipo' => 'rectificatoria'] + $this->acta($esc, [['dni' => $a->dni, 'nota' => 14]], 'ACTA-2026-0001-R1'))
            ->assertCreated();

        $this->assertEquals(14, Nota::where('estudiante_id', $a->id)->where('periodo_id', $esc['actual']->id)->value('nota'));
    }

    public function test_otro_cliente_no_puede_usar_el_codigo_de_un_acta_ajena(): void
    {
        $esc = $this->escenario();
        $a = $this->matriculado($esc);
        $acta = $this->acta($esc, [['dni' => $a->dni, 'nota' => 15]]);

        $this->withToken($this->token())->postJson('/api/v1/actas', $acta)->assertCreated();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token(nombre: 'Otro sistema'))->postJson('/api/v1/actas', $acta)
            ->assertStatus(409)->assertJsonPath('message', fn ($m) => str_contains($m, 'otro sistema'));
    }

    public function test_si_un_estudiante_no_corresponde_no_se_registra_ninguna_nota(): void
    {
        $esc = $this->escenario();
        $a = $this->matriculado($esc);
        $sinMatricula = $this->regular($esc);

        $this->withToken($this->token())->postJson('/api/v1/actas', $this->acta($esc, [
            ['dni' => $a->dni, 'nota' => 15],
            ['dni' => $sinMatricula->dni, 'nota' => 14],
            ['dni' => '99999999', 'nota' => 14],
        ]))->assertUnprocessable()
            ->assertJsonCount(2, 'errores')
            ->assertJsonFragment(['dni' => '99999999', 'motivo' => 'No existe un estudiante con ese DNI.']);

        $this->assertSame(0, Nota::where('periodo_id', $esc['actual']->id)->count());
    }

    public function test_datos_invalidos_y_periodo_cerrado(): void
    {
        $esc = $this->escenario();
        $a = $this->matriculado($esc);
        $token = $this->token();

        $this->withToken($token)->postJson('/api/v1/actas', $this->acta($esc, [['dni' => $a->dni, 'nota' => 21], ['dni' => $a->dni, 'nota' => 12]], 'malo'))
            ->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'notas.0.nota', 'notas.0.dni']);

        $esc['actual']->update(['estado' => EstadoPeriodo::CERRADO]);
        $this->withToken($token)->postJson('/api/v1/actas', $this->acta($esc, [['dni' => $a->dni, 'nota' => 15]]))
            ->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'está cerrado'));
    }

    public function test_el_acta_aplica_rb11_y_retira_al_quinto_desaprobado(): void
    {
        $esc = $this->escenario();
        $a = $this->matriculado($esc, [10, 10, 10]); // 3 desaprobados pendientes del ciclo 1
        $cursos = $esc['programa']->cursosDelCiclo(2)->values();
        $token = $this->token();

        $this->withToken($token)->postJson('/api/v1/actas', ['curso_id' => $cursos[0]->id] + $this->acta($esc, [['dni' => $a->dni, 'nota' => 8]], 'ACTA-A'))
            ->assertCreated()->assertJsonFragment(['estudiante_estado' => 'activo']);
        $this->withToken($token)->postJson('/api/v1/actas', ['curso_id' => $cursos[1]->id] + $this->acta($esc, [['dni' => $a->dni, 'nota' => 9]], 'ACTA-B'))
            ->assertCreated()->assertJsonFragment(['estudiante_estado' => 'retirado']);

        $this->assertSame(EstadoEstudiante::RETIRADO, $a->refresh()->estado);
    }

    public function test_solo_entran_las_ip_permitidas_sin_creer_en_x_forwarded_for(): void
    {
        $token = $this->token();
        $this->withToken($token)->getJson('/api/v1/programas')->assertOk(); // 127.0.0.1

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])->withToken($token)
            ->withHeader('X-Forwarded-For', '127.0.0.1')->getJson('/api/v1/programas')
            ->assertForbidden()->assertJsonPath('message', 'Acceso a la API no permitido desde esta dirección (10.0.0.5).');

        // Sin token y desde otra IP: 403 antes de mirar credenciales (no 401).
        $this->app['auth']->forgetGuards(); // si no, el guard recuerda al cliente de la petición anterior
        $this->flushHeaders(); // y withToken() sigue mandando el token
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])->getJson('/api/v1/programas')->assertForbidden();

        config(['matriculas.api.ips_permitidas' => ['94.72.119.223', '10.0.0.0/24']]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])->withToken($token)->getJson('/api/v1/programas')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->withToken($token)->getJson('/api/v1/programas')->assertForbidden();
    }

    public function test_el_token_vencido_ya_no_sirve(): void
    {
        $token = ClienteApi::create(['nombre' => 'Sistema Académico'])->createToken('pruebas', ClienteApi::HABILIDADES, now()->addDays(90))->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/programas')->assertOk();

        $this->travel(91)->days();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/programas')->assertUnauthorized();
    }

    public function test_el_comando_crea_con_vencimiento_y_rota_el_token(): void
    {
        $this->artisan('integracion:token')->expectsOutputToContain('Vence el '.now()->addDays(90)->format('Y-m-d'))->assertSuccessful();
        $this->artisan('integracion:token', ['--dias' => 30])->assertSuccessful();
        $this->artisan('integracion:token', ['--dias' => 400])->assertFailed();

        $cliente = ClienteApi::firstOrFail();
        $this->assertSame(2, $cliente->tokens()->count());
        $this->assertSame(now()->addDays(30)->format('Y-m-d'), $cliente->tokens()->latest('id')->first()->expires_at->format('Y-m-d'));

        $this->artisan('integracion:token', ['--listar' => true])->expectsOutputToContain('en 30 días')->assertSuccessful();
        $this->artisan('integracion:token', ['--revocar-anteriores' => true])->assertSuccessful();
        $this->assertSame([$cliente->tokens()->max('id')], $cliente->tokens()->pluck('id')->all());
        $this->assertTrue($cliente->refresh()->estado);
    }

    public function test_el_comando_crea_y_revoca_el_token(): void
    {
        $this->artisan('integracion:token')->expectsOutputToContain('cópielo ahora')->assertSuccessful();
        $this->assertSame(1, ClienteApi::firstOrFail()->tokens()->count());

        $this->artisan('integracion:token', ['--revocar' => true])->assertSuccessful();
        $this->assertSame(0, ClienteApi::firstOrFail()->tokens()->count());
        $this->assertFalse(ClienteApi::firstOrFail()->estado);
    }

    public function test_al_cerrar_el_periodo_se_avisa_de_cursos_sin_notas(): void
    {
        $esc = $this->escenario();
        $this->matriculado($esc);

        $this->actingAs($this->usuario(Rol::ADMIN))->get(route('periodos.cerrar.confirmar', $esc['actual']))
            ->assertOk()->assertSee('tienen estudiantes matriculados sin nota')->assertSee('faltan 1 de 1');
    }
}
