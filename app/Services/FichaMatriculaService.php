<?php

namespace App\Services;

use App\Enums\EstadoMatricula;
use App\Exceptions\ReglaNegocioException;
use App\Models\Matricula;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** RF-13 y RF-23: ficha de matrícula en PDF y su código de verificación pública (QR). */
class FichaMatriculaService
{
    /** RF-23: código de verificación de la ficha (no se puede adivinar sin la APP_KEY). */
    public static function codigoVerificacion(Matricula $matricula): string
    {
        $firma = strtoupper(substr(hash_hmac('sha256', 'matricula:'.$matricula->id, (string) (config('matriculas.ficha_hmac_key') ?: config('app.key'))), 0, 10));

        return str_pad((string) $matricula->id, 6, '0', STR_PAD_LEFT).'-'.$firma;
    }

    /** RF-23: devuelve la matrícula de un código válido, o null. */
    public static function porCodigo(string $codigo): ?Matricula
    {
        if (! preg_match('/^(\d{1,10})-([0-9A-F]{10})$/', strtoupper(trim($codigo)), $m)) {
            return null;
        }
        $matricula = Matricula::find((int) $m[1]);

        return $matricula && hash_equals(self::codigoVerificacion($matricula), strtoupper(trim($codigo))) ? $matricula : null;
    }

    /** RF-13: ficha de matrícula en PDF, solo para matrículas confirmadas. */
    public function generarPdf(Matricula $matricula): DomPdf
    {
        if ($matricula->estado !== EstadoMatricula::CONFIRMADA) {
            throw new ReglaNegocioException('La ficha de matrícula solo se emite para matrículas confirmadas (RF-13).');
        }
        $matricula->load(['estudiante.programa', 'periodo', 'detallesActivos.curso']);
        $matricula->setRelation('detalles', $matricula->detallesActivos);

        $codigo = self::codigoVerificacion($matricula);
        $url = route('verificar', $codigo);
        $qr = (new QRCode(new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'svgAddXmlHeader' => true,
            'addQuietzone' => true,
            'quietzoneSize' => 1,
        ])))->render($url);

        return Pdf::loadView('pdf.ficha_matricula', compact('matricula', 'codigo', 'url', 'qr'));
    }
}
