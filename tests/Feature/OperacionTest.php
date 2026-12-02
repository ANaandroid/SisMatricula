<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\AvisoEstudiante;
use App\Models\Estudiante;
use App\Services\NotificacionService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Hallazgos M7, M9 y B1 de la auditoría externa. */
class OperacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_politica_de_seguridad_de_contenido_sin_dominios_externos(): void
    {
        $csp = $this->get('/login')->assertOk()->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('jsdelivr', $this->get('/login')->getContent());
    }

    public function test_pdf_de_matriculas_exige_periodo_y_la_vista_se_pagina(): void
    {
        $this->escenario();
        $this->actingAs($this->usuario(Rol::SECRETARIA));

        $this->get('/reportes/matriculas?periodo_id=&formato=pdf')->assertRedirect()->assertSessionHas('error');
        $this->get('/reportes/matriculas?formato=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/reportes/matriculas')->assertOk()->assertViewHas('matriculas', fn ($m) => $m instanceof LengthAwarePaginator);
    }

    public function test_correos_en_cola_cuando_se_activa(): void
    {
        Mail::fake();
        $est = Estudiante::factory()->create();

        config(['matriculas.correo_en_cola' => true]);
        app(NotificacionService::class)->avisar($est, 'Prueba', ['línea']);
        Mail::assertQueued(AvisoEstudiante::class);

        config(['matriculas.correo_en_cola' => false]);
        app(NotificacionService::class)->avisar($est, 'Prueba', ['línea']);
        Mail::assertSent(AvisoEstudiante::class);
    }
}
