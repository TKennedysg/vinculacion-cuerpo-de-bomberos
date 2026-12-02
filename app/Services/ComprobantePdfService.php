<?php

namespace App\Services;

use App\Models\Comprobante;
use App\Models\LiquidacionDetalle;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class ComprobantePdfService
{
    public function descargar(Comprobante $comprobante): Response
    {
        $comprobante = Comprobante::query()
            ->with([
                'puntoEmision',
                'contribuyente',
                'usuario',
                'formasPago',
                'liquidaciones.predio',
                'permiso.establecimiento',
                'certificado.tipoTramite',
                'certificado.predios',
            ])
            ->findOrFail($comprobante->getKey());

        $puntoEmision = $comprobante->puntoEmision;
        $numeroCompleto = sprintf(
            '%s-%s-%s',
            str_pad((string) $puntoEmision->establecimiento_codigo, 3, '0', STR_PAD_LEFT),
            str_pad((string) $puntoEmision->punto_codigo, 3, '0', STR_PAD_LEFT),
            str_pad((string) $comprobante->secuencial, 9, '0', STR_PAD_LEFT),
        );
        $logoPath = public_path('images/logo-bomberos.png');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        return Pdf::loadView('pdf.comprobante', [
            'comprobante' => $comprobante,
            'numeroCompleto' => $numeroCompleto,
            'detalle' => $this->detalle($comprobante),
            'logoDataUri' => $logoDataUri,
        ])
            ->setPaper('a4')
            ->stream("comprobante-{$numeroCompleto}.pdf");
    }

    /**
     * @return list<array{descripcion: string, valor: string}>
     */
    private function detalle(Comprobante $comprobante): array
    {
        if ($comprobante->tipo === 'PREDIAL') {
            return $comprobante->liquidaciones
                ->map(fn (LiquidacionDetalle $liquidacion): array => [
                    'descripcion' => sprintf(
                        'Contribución predial %d · Clave catastral %s',
                        $liquidacion->anio_fiscal,
                        $liquidacion->predio?->codigo_catastral ?? 'No especificada',
                    ),
                    'valor' => $liquidacion->total,
                ])
                ->all();
        }

        if ($comprobante->tipo === 'PERMISO' && $comprobante->permiso !== null) {
            $permiso = $comprobante->permiso;

            return [[
                'descripcion' => sprintf(
                    '%s · Años %d a %d · %s',
                    $permiso->concepto,
                    $permiso->anio_desde,
                    $permiso->anio_hasta,
                    $permiso->establecimiento?->nombre ?? 'Establecimiento no especificado',
                ),
                'valor' => $comprobante->valor_total,
            ]];
        }

        if ($comprobante->tipo === 'SOLVENCIA' && $comprobante->certificado !== null) {
            $certificado = $comprobante->certificado;
            $tramite = $certificado->tipoTramite?->nombre ?? 'Certificado de solvencia';
            $clavesCatastrales = $certificado->predios
                ->pluck('codigo_catastral')
                ->filter()
                ->implode(', ');
            $descripcion = $tramite;

            if ($clavesCatastrales !== '') {
                $descripcion .= ' · Predios: '.$clavesCatastrales;
            }

            return [[
                'descripcion' => $descripcion,
                'valor' => $certificado->valor,
            ]];
        }

        return [[
            'descripcion' => 'Detalle del cobro',
            'valor' => $comprobante->valor_total,
        ]];
    }
}
