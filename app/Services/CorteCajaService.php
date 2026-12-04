<?php

namespace App\Services;

use App\Models\ArqueoCaja;
use App\Models\Comprobante;
use App\Models\ComprobantePago;
use App\Models\PuntoEmision;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Módulo 5 · Santiago. RF-40 (corte de caja diario por recaudador) y RF-41 (corte consolidado de tesorería).
 *
 * Son consultas sobre `comprobante` y `comprobante_pago`: los cobros de los módulos 3 (predial),
 * 5 (permisos) y 6 (solvencias) aparecen aquí automáticamente. Los comprobantes anulados (X) se
 * cuentan, pero no suman.
 */
class CorteCajaService
{
    /** @var array<string, string> */
    public const RUBROS = [
        'PREDIAL' => 'Contribución predial',
        'SOLVENCIA' => 'Certificado de solvencia',
        'PERMISO' => 'Permiso de funcionamiento',
    ];

    /**
     * RF-41: formas de pago que se detallan con número de documento y entidad bancaria.
     *
     * @var list<string>
     */
    public const FORMAS_CON_DOCUMENTO = ['DEPOSITO', 'TRANSFERENCIA', 'CHEQUE_CERTIFICADO', 'NOTA_CREDITO'];

    /**
     * RF-40: corte individual del recaudador en una fecha.
     *
     * @return array<string, mixed>
     */
    public function porRecaudador(User $recaudador, string $fecha): array
    {
        $dia = $this->validarFecha($fecha);

        $comprobantes = Comprobante::query()
            ->with(['formasPago', 'puntoEmision'])
            ->where('usuario_id', $recaudador->getKey())
            ->whereDate('fecha_emision', $dia->toDateString())
            ->orderBy('tipo')
            ->orderBy('punto_emision_id')
            ->orderBy('secuencial')
            ->get();

        $activos = $comprobantes->where('estado', 'A');

        $rubros = $comprobantes
            ->groupBy(fn (Comprobante $comprobante): string => $comprobante->tipo.'|'.$comprobante->punto_emision_id)
            ->map(function (Collection $grupo): array {
                /** @var Comprobante $primero */
                $primero = $grupo->first();
                $activosDelGrupo = $grupo->where('estado', 'A');

                return [
                    'tipo' => $primero->tipo,
                    'rubro' => self::RUBROS[$primero->tipo] ?? $primero->tipo,
                    'serie' => $this->serie($primero->puntoEmision),
                    'desde' => $grupo->min('secuencial'),
                    'hasta' => $grupo->max('secuencial'),
                    'emitidos' => $grupo->count(),
                    'anulados' => $grupo->where('estado', 'X')->count(),
                    'total' => self::aTexto($this->sumarComprobantes($activosDelGrupo)),
                    'efectivo' => self::aTexto($this->sumarFormas($activosDelGrupo, ['EFECTIVO'])),
                ];
            })
            ->values()
            ->all();

        $arqueo = ArqueoCaja::query()
            ->where('usuario_id', $recaudador->getKey())
            ->whereDate('fecha', $dia->toDateString())
            ->latest('id')
            ->first();

        return [
            'fecha' => $dia->format('d/m/Y'),
            'recaudador' => $recaudador->nombres,
            'rubros' => $rubros,
            'formas_pago' => $this->totalesPorForma($activos),
            'emitidos' => $comprobantes->count(),
            'anulados' => $comprobantes->where('estado', 'X')->count(),
            'total' => self::aTexto($this->sumarComprobantes($activos)),
            'total_efectivo' => self::aTexto($this->sumarFormas($activos, ['EFECTIVO'])),
            'arqueo' => $arqueo === null ? null : [
                'total_contado' => $arqueo->total_contado,
                'total_sistema' => $arqueo->total_sistema,
                'diferencia' => $arqueo->diferencia,
            ],
        ];
    }

    /**
     * RF-41: consolidado de todos los recaudadores en un periodo.
     *
     * @return array<string, mixed>
     */
    public function consolidado(string $desde, string $hasta): array
    {
        $inicio = $this->validarFecha($desde);
        $fin = $this->validarFecha($hasta);

        if ($inicio->isAfter($fin)) {
            throw new DomainException('La fecha "desde" no puede ser mayor que la fecha "hasta".');
        }

        $comprobantes = Comprobante::query()
            ->with(['formasPago', 'puntoEmision', 'usuario', 'contribuyente'])
            ->whereDate('fecha_emision', '>=', $inicio->toDateString())
            ->whereDate('fecha_emision', '<=', $fin->toDateString())
            ->orderBy('fecha_emision')
            ->orderBy('punto_emision_id')
            ->orderBy('secuencial')
            ->get();

        $activos = $comprobantes->where('estado', 'A');

        $recaudadores = $activos
            ->groupBy('usuario_id')
            ->map(fn (Collection $grupo): array => [
                'recaudador' => $grupo->first()->usuario?->nombres ?? 'Sin usuario',
                'comprobantes' => $grupo->count(),
                'total' => self::aTexto($this->sumarComprobantes($grupo)),
                'efectivo' => self::aTexto($this->sumarFormas($grupo, ['EFECTIVO'])),
                'credito' => self::aTexto($this->sumarFormas($grupo, ['CREDITO'])),
            ])
            ->sortBy('recaudador')
            ->values()
            ->all();

        $rubros = [];

        foreach (self::RUBROS as $tipo => $etiqueta) {
            $delRubro = $activos->where('tipo', $tipo);

            if ($delRubro->isNotEmpty()) {
                $rubros[] = [
                    'rubro' => $etiqueta,
                    'comprobantes' => $delRubro->count(),
                    'total' => self::aTexto($this->sumarComprobantes($delRubro)),
                ];
            }
        }

        $documentos = [];

        foreach ($activos as $comprobante) {
            foreach ($comprobante->formasPago as $pago) {
                if (! in_array($pago->forma_pago, self::FORMAS_CON_DOCUMENTO, true)) {
                    continue;
                }

                $documentos[] = [
                    'forma_pago' => self::etiquetaFormaPago($pago->forma_pago),
                    'numero_documento' => $pago->numero_documento ?: '—',
                    'banco' => $pago->banco ?: '—',
                    'valor' => self::aTexto(self::aCentavos($pago->valor)),
                    'comprobante' => $this->serie($comprobante->puntoEmision).'-'.$comprobante->secuencial,
                    'fecha' => $comprobante->fecha_emision?->format('d/m/Y'),
                    'contribuyente' => $comprobante->contribuyente?->razon_social ?? '—',
                ];
            }
        }

        $bruto = $this->sumarComprobantes($activos);
        $credito = $this->sumarFormas($activos, ['CREDITO']);

        return [
            'desde' => $inicio->format('d/m/Y'),
            'hasta' => $fin->format('d/m/Y'),
            'recaudadores' => $recaudadores,
            'rubros' => $rubros,
            'formas_pago' => $this->totalesPorForma($activos),
            'documentos' => $documentos,
            'emitidos' => $comprobantes->count(),
            'anulados' => $comprobantes->where('estado', 'X')->count(),
            'total_bruto' => self::aTexto($bruto),
            'ventas_credito' => self::aTexto($credito),
            'total_neto' => self::aTexto($bruto - $credito),
            'total_efectivo' => self::aTexto($this->sumarFormas($activos, ['EFECTIVO'])),
        ];
    }

    public static function etiquetaFormaPago(string $formaPago): string
    {
        return PermisoFuncionamientoService::FORMAS_PAGO[$formaPago] ?? $formaPago;
    }

    /**
     * @param  Collection<int, Comprobante>  $comprobantes
     * @return list<array{forma_pago: string, total: string}>
     */
    private function totalesPorForma(Collection $comprobantes): array
    {
        $totales = [];

        foreach (array_keys(PermisoFuncionamientoService::FORMAS_PAGO) as $forma) {
            $centavos = $this->sumarFormas($comprobantes, [$forma]);

            if ($centavos !== 0) {
                $totales[] = ['forma_pago' => self::etiquetaFormaPago($forma), 'total' => self::aTexto($centavos)];
            }
        }

        return $totales;
    }

    /**
     * @param  Collection<int, Comprobante>  $comprobantes
     */
    private function sumarComprobantes(Collection $comprobantes): int
    {
        return (int) $comprobantes->sum(fn (Comprobante $comprobante): int => self::aCentavos($comprobante->valor_total));
    }

    /**
     * @param  Collection<int, Comprobante>  $comprobantes
     * @param  list<string>  $formas
     */
    private function sumarFormas(Collection $comprobantes, array $formas): int
    {
        return (int) $comprobantes->sum(fn (Comprobante $comprobante): int => (int) $comprobante->formasPago
            ->whereIn('forma_pago', $formas)
            ->sum(fn (ComprobantePago $pago): int => self::aCentavos($pago->valor)));
    }

    private function serie(?PuntoEmision $punto): string
    {
        return $punto === null ? '—' : "{$punto->establecimiento_codigo}-{$punto->punto_codigo}";
    }

    private function validarFecha(string $fecha): CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new DomainException('La fecha no es válida.');
        }

        try {
            $dia = CarbonImmutable::createFromFormat('!Y-m-d', $fecha);
        } catch (Throwable) {
            $dia = false;
        }

        if ($dia === false || $dia === null || $dia->format('Y-m-d') !== $fecha) {
            throw new DomainException('La fecha no es válida.');
        }

        return $dia;
    }

    private static function aCentavos(mixed $valor): int
    {
        return ArqueoCajaService::aCentavos($valor);
    }

    private static function aTexto(int $centavos): string
    {
        return ArqueoCajaService::aTexto($centavos);
    }
}
