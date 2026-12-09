<?php

namespace App\Services;

use App\Models\Contribuyente;
use App\Models\LiquidacionDetalle;
use App\Models\Predio;
use Illuminate\Database\Eloquent\Builder;

class EstadoCuentaPredialService
{
    /**
     * @return array{adeuda: bool, anios: array<int, int>}
     */
    public function adeuda(Contribuyente $contribuyente): array
    {
        $predios = Predio::query()
            ->where('contribuyente_id', $contribuyente->getKey())
            ->where('estado', 'ACTIVO')
            ->whereNotNull('fecha_inicio_contribucion')
            ->get(['id', 'fecha_inicio_contribucion']);

        if ($predios->isEmpty()) {
            return ['adeuda' => false, 'anios' => []];
        }

        $pagadosPorPredio = LiquidacionDetalle::query()
            ->whereIn('predio_id', $predios->modelKeys())
            ->whereHas('comprobante', function (Builder $query): void {
                $query->where('tipo', 'PREDIAL')->where('estado', 'A');
            })
            ->get(['predio_id', 'anio_fiscal'])
            ->groupBy('predio_id')
            ->map(fn ($liquidaciones): array => $liquidaciones
                ->pluck('anio_fiscal')
                ->map(fn (int|string $anio): int => (int) $anio)
                ->all());

        $aniosAdeudados = [];
        $anioActual = now()->year;

        foreach ($predios as $predio) {
            $aniosPagados = $pagadosPorPredio->get($predio->getKey(), []);

            for ($anioFiscal = $predio->fecha_inicio_contribucion->year; $anioFiscal <= $anioActual; $anioFiscal++) {
                if (! in_array($anioFiscal, $aniosPagados, true)) {
                    $aniosAdeudados[] = $anioFiscal;
                }
            }
        }

        $aniosAdeudados = array_values(array_unique($aniosAdeudados));
        sort($aniosAdeudados, SORT_NUMERIC);

        return [
            'adeuda' => $aniosAdeudados !== [],
            'anios' => $aniosAdeudados,
        ];
    }

    /**
     * @return array<int, int>
     */
    public function aniosAdeudadosParaPredio(Predio $predio): array
    {
        if ($predio->estado !== 'ACTIVO' || $predio->fecha_inicio_contribucion === null) {
            return [];
        }

        $aniosPagados = LiquidacionDetalle::query()
            ->where('predio_id', $predio->getKey())
            ->whereHas('comprobante', function (Builder $query): void {
                $query->where('tipo', 'PREDIAL')->where('estado', 'A');
            })
            ->pluck('anio_fiscal')
            ->map(fn (int|string $anio): int => (int) $anio)
            ->all();

        $aniosAdeudados = [];

        for ($anioFiscal = $predio->fecha_inicio_contribucion->year; $anioFiscal <= now()->year; $anioFiscal++) {
            if (! in_array($anioFiscal, $aniosPagados, true)) {
                $aniosAdeudados[] = $anioFiscal;
            }
        }

        return $aniosAdeudados;
    }
}
