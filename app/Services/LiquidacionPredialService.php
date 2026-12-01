<?php

namespace App\Services;

use App\Models\Predio;
use InvalidArgumentException;

class LiquidacionPredialService
{
    private const TASA_POR_MIL = 15;

    private const DENOMINADOR_TASA = 100_000;

    private const MINIMO_ANUAL_CENTAVOS = 125;

    /**
     * @param  array<int, int|string>  $anios
     * @return array{
     *     filas: array<int, array<string, int|string>>,
     *     sumas: array<string, string>
     * }
     */
    public function calcular(Predio $predio, array $anios): array
    {
        $anios = $this->normalizarAnios($predio, $anios);
        $filas = [];
        $sumasCentavos = [
            'avaluo' => 0,
            'subtotal' => 0,
            'valor_descuento' => 0,
            'total_base' => 0,
            'intereses' => 0,
            'multa' => 0,
            'gastos_administrativos' => 0,
            'total' => 0,
        ];

        foreach ($anios as $anioFiscal) {
            $avaluoCentavos = $this->obtenerAvaluoParaPeriodo($predio, $anioFiscal);
            $subtotalCentavos = $this->redondearDivision(
                $avaluoCentavos * self::TASA_POR_MIL,
                self::DENOMINADOR_TASA,
            );
            $porcentajeDescuento = $this->porcentajeDescuentoPendiente($predio, $anioFiscal);
            $valorDescuentoCentavos = $this->redondearDivision($subtotalCentavos * $porcentajeDescuento, 10_000);
            $totalBaseCentavos = max(0, $subtotalCentavos - $valorDescuentoCentavos);
            $interesesCentavos = $this->calcularInteresesPendientes($predio, $anioFiscal);
            $multaCentavos = $this->calcularMultaPendiente($predio, $anioFiscal);
            $gastosAdministrativosCentavos = $this->calcularGastosAdministrativosPendientes($totalBaseCentavos);
            $totalCentavos = $totalBaseCentavos + $interesesCentavos + $multaCentavos + $gastosAdministrativosCentavos;

            $filas[] = [
                'predio_id' => (int) $predio->getKey(),
                'anio_fiscal' => $anioFiscal,
                'avaluo' => $this->convertirCentavosADecimal($avaluoCentavos),
                'subtotal' => $this->convertirCentavosADecimal($subtotalCentavos),
                'porcentaje_descuento' => $this->convertirPuntosBaseAPorcentaje($porcentajeDescuento),
                'valor_descuento' => $this->convertirCentavosADecimal($valorDescuentoCentavos),
                'total_base' => $this->convertirCentavosADecimal($totalBaseCentavos),
                'intereses' => $this->convertirCentavosADecimal($interesesCentavos),
                'multa' => $this->convertirCentavosADecimal($multaCentavos),
                'gastos_administrativos' => $this->convertirCentavosADecimal($gastosAdministrativosCentavos),
                'total' => $this->convertirCentavosADecimal($totalCentavos),
            ];

            foreach ($sumasCentavos as $campo => $sumaActual) {
                $valorFila = match ($campo) {
                    'avaluo' => $avaluoCentavos,
                    'subtotal' => $subtotalCentavos,
                    'valor_descuento' => $valorDescuentoCentavos,
                    'total_base' => $totalBaseCentavos,
                    'intereses' => $interesesCentavos,
                    'multa' => $multaCentavos,
                    'gastos_administrativos' => $gastosAdministrativosCentavos,
                    'total' => $totalCentavos,
                };

                $sumasCentavos[$campo] = $sumaActual + $valorFila;
            }
        }

        return [
            'filas' => $filas,
            'sumas' => array_map(
                fn (int $centavos): string => $this->convertirCentavosADecimal($centavos),
                $sumasCentavos,
            ),
        ];
    }

    /**
     * @param  array<int, int|string>  $anios
     * @return array<int, int>
     */
    private function normalizarAnios(Predio $predio, array $anios): array
    {
        if ($anios === []) {
            throw new InvalidArgumentException('Debe seleccionar al menos un periodo fiscal.');
        }

        $fechaInicio = $predio->fecha_inicio_contribucion;

        if ($fechaInicio === null) {
            throw new InvalidArgumentException('El predio no tiene fecha inicial de contribución.');
        }

        $aniosNormalizados = [];

        foreach ($anios as $anioFiscal) {
            $anio = filter_var($anioFiscal, FILTER_VALIDATE_INT);

            if ($anio === false || $anio < 1 || $anio > now()->year) {
                throw new InvalidArgumentException('El periodo fiscal seleccionado no es válido.');
            }

            if ($anio < $fechaInicio->year) {
                throw new InvalidArgumentException('El periodo fiscal es anterior al inicio de la contribución del predio.');
            }

            if (in_array($anio, $aniosNormalizados, true)) {
                throw new InvalidArgumentException('No se puede liquidar dos veces el mismo periodo en una operación.');
            }

            $aniosNormalizados[] = $anio;
        }

        sort($aniosNormalizados, SORT_NUMERIC);

        return $aniosNormalizados;
    }

    private function porcentajeDescuentoPendiente(Predio $predio, int $anioFiscal): int
    {
        /** TODO(regla-pendiente): definir beneficiarios y porcentaje de descuento con el Cuerpo de Bomberos. */
        return 0;
    }

    private function obtenerAvaluoParaPeriodo(Predio $predio, int $anioFiscal): int
    {
        /** TODO(regla-pendiente): confirmar si se usa el avalúo actual o el avalúo histórico de cada año. */
        return $this->convertirADolaresEnCentavos((string) $predio->avaluo_actual);
    }

    private function calcularInteresesPendientes(Predio $predio, int $anioFiscal): int
    {
        /** TODO(regla-pendiente): definir tasa y fecha inicial para calcular intereses por mora. */
        return 0;
    }

    private function calcularMultaPendiente(Predio $predio, int $anioFiscal): int
    {
        /** TODO(regla-pendiente): definir la fórmula de multas por periodo fiscal. */
        return 0;
    }

    private function calcularGastosAdministrativosPendientes(int $totalBaseCentavos): int
    {
        /** TODO(regla-pendiente): confirmar si el mínimo anual se compara antes o después de descuentos. */
        return max(0, self::MINIMO_ANUAL_CENTAVOS - $totalBaseCentavos);
    }

    private function convertirADolaresEnCentavos(string $valor): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $valor)) {
            throw new InvalidArgumentException('El avalúo del predio debe ser un valor decimal positivo.');
        }

        [$dolares, $centavos] = array_pad(explode('.', $valor, 2), 2, '0');

        return ((int) $dolares * 100) + (int) str_pad($centavos, 2, '0');
    }

    private function convertirCentavosADecimal(int $centavos): string
    {
        return intdiv($centavos, 100).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private function convertirPuntosBaseAPorcentaje(int $puntosBase): string
    {
        return intdiv($puntosBase, 100).'.'.str_pad((string) ($puntosBase % 100), 2, '0', STR_PAD_LEFT);
    }

    private function redondearDivision(int $numerador, int $denominador): int
    {
        return intdiv($numerador + intdiv($denominador, 2), $denominador);
    }
}
