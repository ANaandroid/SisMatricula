<?php

namespace Database\Seeders;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Enums\EstadoPeriodo;
use App\Enums\Rol;
use App\Enums\TipoDetalle;
use App\Enums\TipoIngreso;
use App\Enums\TipoPago;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use App\Services\NotaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Datos FICTICIOS para la demostración (no corresponden a personas reales).
 * Contraseña de todas las cuentas demo: Demo_2026! (cambiar fuera del entorno local).
 */
class DemoSeeder extends Seeder
{
    private const CLAVE = 'Demo_2026!';

    public function run(): void
    {
        // C1: las cuentas demo tienen contraseña pública. En producción solo con DEMO_PERMITIDA=true.
        if (app()->isProduction() && ! config('matriculas.demo_permitida')) {
            $this->command?->error('DemoSeeder bloqueado en producción: defina DEMO_PERMITIDA=true solo si el sistema es una demostración.');

            return;
        }

        foreach ([[Rol::ADMIN, 'Administrador Demo', 'admin@iestp.test'], [Rol::SECRETARIA, 'Secretaría Académica Demo', 'secretaria@iestp.test'], [Rol::TESORERIA, 'Tesorería Demo', 'tesoreria@iestp.test']] as [$rol, $nombre, $correo]) {
            User::updateOrCreate(['email' => $correo], ['name' => $nombre, 'password' => self::CLAVE, 'role' => $rol, 'estado' => true]);
        }

        // Períodos: dos cerrados y el actual con matrícula abierta (fechas relativas a hoy).
        $p1 = Periodo::updateOrCreate(['nombre' => '2025-2'], ['fecha_inicio' => now()->subMonths(13), 'fecha_fin' => now()->subMonths(8), 'fecha_inicio_matricula' => now()->subMonths(13), 'fecha_fin_matricula' => now()->subMonths(12)->subDays(15), 'estado' => EstadoPeriodo::CERRADO]);
        $p2 = Periodo::updateOrCreate(['nombre' => '2026-1'], ['fecha_inicio' => now()->subMonths(7), 'fecha_fin' => now()->subMonths(2), 'fecha_inicio_matricula' => now()->subMonths(7), 'fecha_fin_matricula' => now()->subMonths(6)->subDays(15), 'estado' => EstadoPeriodo::CERRADO]);
        $actual = Periodo::updateOrCreate(['nombre' => '2026-2'], ['fecha_inicio' => now()->subDays(20), 'fecha_fin' => now()->addMonths(4), 'fecha_inicio_matricula' => now()->subDays(10), 'fecha_fin_matricula' => now()->addDays(20), 'estado' => EstadoPeriodo::ACTIVO]);

        $apsti = Programa::where('nombre', 'like', 'Arquitectura%')->firstOrFail();
        $notas = app(NotaService::class);
        Storage::disk('local')->put('vouchers/demo/voucher-demo.pdf', $this->pdfMinimo());

        // 1) Regular apto: cursó ciclos 1 y 2; tiene 2 cursos desaprobados pendientes.
        $regular = $this->estudiante('estudiante@iestp.test', '70000001', 'Ana Lucía', 'Quispe Mamani', $apsti, 3, 2025);
        $this->matriculaConfirmada($regular, $p1, 1);
        $this->matriculaConfirmada($regular, $p2, 2);
        $this->notasCiclo($notas, $regular, $p1, 1, ['Matemática aplicada' => 10]);
        $this->notasCiclo($notas, $regular, $p2, 2, ['Redes de computadoras I' => 11]);

        // 2) Ingresante: primer ciclo, sin matrículas previas (no requiere ficha de notas).
        $this->estudiante('ingresante@iestp.test', '70000002', 'Carlos', 'Huamán Ccori', $apsti, 1, (int) date('Y'));

        // 3) Retirado: llegó a 5 cursos desaprobados pendientes (RB-11).
        $retirado = $this->estudiante('retirado@iestp.test', '70000003', 'Pedro', 'Condori Apaza', $apsti, 3, 2025);
        $this->matriculaConfirmada($retirado, $p1, 1);
        $this->notasCiclo($notas, $retirado, $p1, 1, ['Fundamentos de programación' => 8, 'Arquitectura de computadoras' => 9, 'Ofimática' => 10, 'Comunicación oral' => 7, 'Matemática aplicada' => 6]);

        // 4) Matrícula del período actual con pagos confirmados (pendiente de confirmar por Secretaría).
        $pagada = $this->estudiante('rosa@iestp.test', '70000004', 'Rosa', 'Mamani Huillca', $apsti, 2, 2026);
        $this->matriculaConfirmada($pagada, $p2, 1);
        $this->notasCiclo($notas, $pagada, $p2, 1, []);
        $m = $this->matricula($pagada, $actual, 2, EstadoMatricula::PAGADA);
        $this->pago($m, TipoPago::FICHA_NOTAS, 1.00, EstadoPago::CONFIRMADO, 'OP-100201');
        $this->pago($m, TipoPago::MATRICULA, 100.00, EstadoPago::CONFIRMADO, 'OP-100201');

        // 5) Matrícula del período actual con voucher por verificar (bandeja de Tesorería).
        $pendiente = $this->estudiante('luis@iestp.test', '70000005', 'Luis', 'Ccahua Puma', $apsti, 1, (int) date('Y'));
        $m = $this->matricula($pendiente, $actual, 1, EstadoMatricula::PENDIENTE);
        $this->pago($m, TipoPago::MATRICULA, 100.00, EstadoPago::PENDIENTE, 'OP-100355');
    }

    private function estudiante(string $correo, string $dni, string $nombres, string $apellidos, Programa $programa, int $ciclo, int $anio): Estudiante
    {
        $user = User::updateOrCreate(['email' => $correo], ['name' => "$nombres $apellidos", 'password' => self::CLAVE, 'role' => Rol::ESTUDIANTE, 'estado' => true]);

        return Estudiante::updateOrCreate(['dni' => $dni], [
            'user_id' => $user->id, 'programa_id' => $programa->id, 'nombres' => $nombres, 'apellidos' => $apellidos,
            'ciclo_actual' => $ciclo, 'tipo_ingreso' => TipoIngreso::EXAMEN, 'anio_ingreso' => $anio, 'estado' => EstadoEstudiante::ACTIVO,
        ]);
    }

    private function matricula(Estudiante $e, Periodo $p, int $ciclo, EstadoMatricula $estado): Matricula
    {
        $m = Matricula::updateOrCreate(['estudiante_id' => $e->id, 'periodo_id' => $p->id], ['ciclo' => $ciclo, 'estado' => $estado, 'fecha_matricula' => $p->fecha_inicio_matricula]);
        foreach ($e->programa->cursosDelCiclo($ciclo) as $c) {
            $m->detalles()->firstOrCreate(['curso_id' => $c->id], ['tipo' => TipoDetalle::REGULAR]);
        }

        return $m;
    }

    private function matriculaConfirmada(Estudiante $e, Periodo $p, int $ciclo): void
    {
        $m = $this->matricula($e, $p, $ciclo, EstadoMatricula::CONFIRMADA);
        $this->pago($m, TipoPago::MATRICULA, 100.00, EstadoPago::CONFIRMADO, 'OP-'.$e->dni.$ciclo);
    }

    /** Registra las notas del ciclo: aprobadas (14–17) salvo las indicadas. */
    private function notasCiclo(NotaService $servicio, Estudiante $e, Periodo $p, int $ciclo, array $desaprobadas): void
    {
        foreach ($e->programa->cursosDelCiclo($ciclo) as $i => $curso) {
            $valor = $desaprobadas[$curso->nombre] ?? (14 + $i % 4);
            $servicio->registrar($e, $curso, $p, $valor);
        }
    }

    private function pago(Matricula $m, TipoPago $tipo, float $monto, EstadoPago $estado, string $op): void
    {
        Pago::updateOrCreate(['matricula_id' => $m->id, 'tipo' => $tipo], [
            'estudiante_id' => $m->estudiante_id, 'periodo_id' => $m->periodo_id, 'monto' => $monto,
            'fecha_pago' => $m->fecha_matricula, 'n_operacion' => $op, 'comprobante' => 'vouchers/demo/voucher-demo.pdf', 'estado' => $estado,
        ]);
    }

    private function pdfMinimo(): string
    {
        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 150]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
    }
}
