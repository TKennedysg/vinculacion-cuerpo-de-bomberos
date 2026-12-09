<?php

namespace App\Services;

use App\Models\ArqueoCaja;
use App\Models\ComprobantePago;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Módulo 5 · Santiago. RF-39: arqueo físico de efectivo por denominación.
 */
class ArqueoCajaService
{
    /**
     * Billetes y monedas del RF-39. El valor está en centavos para no perder precisión.
     *
     * @var array<string, array{tipo: string, centavos: int, etiqueta: string}>
     */
    public const DENOMINACIONES = [
        'B100' => ['tipo' => 'BILLETE', 'centavos' => 10000, 'etiqueta' => 'Billete de $100'],
        'B50' => ['tipo' => 'BILLETE', 'centavos' => 5000, 'etiqueta' => 'Billete de $50'],
        'B20' => ['tipo' => 'BILLETE', 'centavos' => 2000, 'etiqueta' => 'Billete de $20'],
        'B10' => ['tipo' => 'BILLETE', 'centavos' => 1000, 'etiqueta' => 'Billete de $10'],
        'B5' => ['tipo' => 'BILLETE', 'centavos' => 500, 'etiqueta' => 'Billete de $5'],
        'B2' => ['tipo' => 'BILLETE', 'centavos' => 200, 'etiqueta' => 'Billete de $2'],
        'B1' => ['tipo' => 'BILLETE', 'centavos' => 100, 'etiqueta' => 'Billete de $1'],
        'M100' => ['tipo' => 'MONEDA', 'centavos' => 100, 'etiqueta' => 'Moneda de $1.00'],
        'M50' => ['tipo' => 'MONEDA', 'centavos' => 50, 'etiqueta' => 'Moneda de $0.50'],
        'M25' => ['tipo' => 'MONEDA', 'centavos' => 25, 'etiqueta' => 'Moneda de $0.25'],
        'M10' => ['tipo' => 'MONEDA', 'centavos' => 10, 'etiqueta' => 'Moneda de $0.10'],
        'M5' => ['tipo' => 'MONEDA', 'centavos' => 5, 'etiqueta' => 'Moneda de $0.05'],
        'M1' => ['tipo' => 'MONEDA', 'centavos' => 1, 'etiqueta' => 'Moneda de $0.01'],
    ];

    private const CANTIDAD_MAXIMA = 1_000_000;

    /**
     * Efectivo cobrado por un recaudador en una fecha, según los comprobantes activos del sistema.
     */
    public function efectivoCobradoCentavos(int $usuarioId, string $fecha): int
    {
        return (int) ComprobantePago::query()
            ->where('forma_pago', 'EFECTIVO')
            ->whereHas('comprobante', fn ($query) => $query
                ->where('usuario_id', $usuarioId)
                ->whereDate('fecha_emision', $fecha)
                ->where('estado', 'A'))
            ->get()
            ->sum(fn (ComprobantePago $pago): int => self::aCentavos($pago->valor));
    }

    /**
     * @param  array<string, mixed>|null  $cantidades
     */
    public static function totalContadoCentavos(?array $cantidades): int
    {
        $total = 0;

        foreach (self::DENOMINACIONES as $clave => $denominacion) {
            $total += max(0, (int) ($cantidades[$clave] ?? 0)) * $denominacion['centavos'];
        }

        return $total;
    }

    /**
     * Registra el conteo físico y lo compara con el efectivo del sistema.
     * Diferencia positiva = sobrante; negativa = faltante.
     *
     * @param  array<string, mixed>  $cantidades  Cantidad por clave de DENOMINACIONES (B100, M25, ...).
     */
    public function registrar(User $recaudador, string $fecha, array $cantidades, User $registradoPor): ArqueoCaja
    {
        if (! $registradoPor->esAdministrador() && (int) $registradoPor->getKey() !== (int) $recaudador->getKey()) {
            throw new DomainException('Solo puedes registrar el arqueo de tu propia caja.');
        }

        if (! $recaudador->esRecaudador() && ! $recaudador->esAdministrador()) {
            throw new DomainException('El arqueo solo se registra para usuarios que cobran (recaudador o administrador).');
        }

        $dia = self::validarFecha($fecha);

        $conteo = [];

        foreach (self::DENOMINACIONES as $clave => $denominacion) {
            $valor = $cantidades[$clave] ?? 0;

            if ($valor === null || $valor === '') {
                $valor = 0;
            }

            if (filter_var($valor, FILTER_VALIDATE_INT) === false || (int) $valor < 0 || (int) $valor > self::CANTIDAD_MAXIMA) {
                throw new DomainException("La cantidad de \"{$denominacion['etiqueta']}\" debe ser un número entero entre 0 y ".self::CANTIDAD_MAXIMA.'.');
            }

            $conteo[$clave] = (int) $valor;
        }

        $contado = self::totalContadoCentavos($conteo);
        $sistema = $this->efectivoCobradoCentavos((int) $recaudador->getKey(), $dia);

        return DB::transaction(function () use ($recaudador, $dia, $conteo, $contado, $sistema): ArqueoCaja {
            $arqueo = ArqueoCaja::query()->create([
                'usuario_id' => $recaudador->getKey(),
                'fecha' => $dia,
                'total_contado' => self::aTexto($contado),
                'total_sistema' => self::aTexto($sistema),
                'diferencia' => self::aTexto($contado - $sistema),
            ]);

            foreach (self::DENOMINACIONES as $clave => $denominacion) {
                $arqueo->detalles()->create([
                    'tipo' => $denominacion['tipo'],
                    'denominacion' => self::aTexto($denominacion['centavos']),
                    'cantidad' => $conteo[$clave],
                    'subtotal' => self::aTexto($conteo[$clave] * $denominacion['centavos']),
                ]);
            }

            return $arqueo->load('detalles');
        });
    }

    public static function validarFecha(string $fecha): string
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

        if ($dia->isAfter(now()->endOfDay())) {
            throw new DomainException('No se puede registrar un arqueo con fecha futura.');
        }

        return $fecha;
    }

    /**
     * Montos guardados como DECIMAL(12,2) ("25.50") a centavos, sin pasar por float.
     */
    public static function aCentavos(mixed $valor): int
    {
        $texto = trim((string) $valor);
        $negativo = str_starts_with($texto, '-');
        $centavos = PermisoFuncionamientoService::aCentavosOCero(ltrim($texto, '-'));

        return $negativo ? -$centavos : $centavos;
    }

    public static function aTexto(int $centavos): string
    {
        return PermisoFuncionamientoService::aTexto($centavos);
    }
}
