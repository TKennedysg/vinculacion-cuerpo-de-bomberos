<?php

namespace App\Services;

use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\Establecimiento;
use App\Models\PermisoFuncionamiento;
use App\Models\User;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Módulo 5 · Santiago. Emisión y cobro del permiso de funcionamiento (RF-30 a RF-32).
 */
class PermisoFuncionamientoService
{
    public const TIPO_COMPROBANTE = 'PERMISO';

    public const CONCEPTO_POR_DEFECTO = 'Tasa de Permiso de Funcionamiento';

    /**
     * RF-31: solo personas naturales o jurídicas registradas con RUC o cédula.
     *
     * @var list<string>
     */
    public const TIPOS_IDENTIFICACION_PERMITIDOS = ['RUC', 'CEDULA'];

    /**
     * Formas de pago del RF-22: se usan las del servicio común de cobro (Módulo 4).
     *
     * @var array<string, string>
     */
    public const FORMAS_PAGO = RegistroCobroService::FORMAS_PAGO;

    public function __construct(private RegistroCobroService $registroCobro) {}

    /**
     * Registra el cobro del permiso en una sola transacción: comprobante, formas de pago y permiso.
     *
     * @param  array{
     *     contribuyente_id: int|string,
     *     establecimiento_id: int|string,
     *     concepto?: string|null,
     *     anio_desde: int|string,
     *     anio_hasta: int|string,
     *     valor: float|int|string,
     *     direccion_local?: string|null,
     *     observacion?: string|null,
     *     pagos: array<array-key, array{forma_pago: string, valor: float|int|string|null, numero_documento?: string|null, banco?: string|null}>
     * }  $datos
     */
    public function emitir(array $datos, User $usuario): PermisoFuncionamiento
    {
        $puntoEmision = $usuario->puntoEmision;

        if ($puntoEmision === null) {
            throw new DomainException('Tu usuario no tiene un punto de emisión asignado. Pide al administrador que te asigne uno.');
        }

        $anioDesde = (int) $datos['anio_desde'];
        $anioHasta = (int) $datos['anio_hasta'];

        if ($anioDesde > $anioHasta) {
            throw new DomainException('El año "desde" no puede ser mayor que el año "hasta".');
        }

        $valorCentavos = self::aCentavos($datos['valor']);

        if ($valorCentavos === null || $valorCentavos <= 0) {
            throw new DomainException('El valor a cancelar debe ser mayor a $0.00.');
        }

        $pagos = $this->normalizarPagos($datos['pagos'] ?? []);
        $sumaCentavos = array_sum(array_column($pagos, 'centavos'));

        if ($sumaCentavos !== $valorCentavos) {
            throw new DomainException(sprintf(
                'Las formas de pago suman $%s y el valor a cancelar es $%s. La diferencia debe ser $0.00.',
                self::aTexto($sumaCentavos),
                self::aTexto($valorCentavos),
            ));
        }

        $contribuyente = Contribuyente::query()->findOrFail($datos['contribuyente_id']);

        if (! in_array($contribuyente->tipo_identificacion, self::TIPOS_IDENTIFICACION_PERMITIDOS, true)) {
            throw new DomainException('El permiso de funcionamiento solo se emite a contribuyentes con RUC o cédula.');
        }

        if ($contribuyente->estado !== 'ACTIVO') {
            throw new DomainException('El contribuyente está inactivo.');
        }

        $establecimiento = Establecimiento::query()->findOrFail($datos['establecimiento_id']);

        if ((int) $establecimiento->contribuyente_id !== (int) $contribuyente->getKey()) {
            throw new DomainException('El establecimiento no pertenece al contribuyente seleccionado.');
        }

        if ($establecimiento->estado !== 'ACTIVO') {
            throw new DomainException('El establecimiento está inactivo.');
        }

        $direccionLocal = trim((string) ($datos['direccion_local'] ?? ''));
        $permiso = null;

        try {
            // RF-24: comprobante, formas de pago y permiso en una sola transacción, con la secuencia de tesorería.
            $this->registroCobro->registrar(
                $puntoEmision,
                [
                    'tipo' => self::TIPO_COMPROBANTE,
                    'fecha_emision' => now()->toDateString(),
                    'contribuyente_id' => (int) $contribuyente->getKey(),
                    'usuario_id' => (int) $usuario->getKey(),
                    'valor_total' => self::aTexto($valorCentavos),
                    'observacion' => filled($datos['observacion'] ?? null) ? trim((string) $datos['observacion']) : 'SIN NOVEDAD',
                ],
                array_map(fn (array $pago): array => [
                    'forma_pago' => $pago['forma_pago'],
                    'valor' => self::aTexto($pago['centavos']),
                    'numero_documento' => $pago['numero_documento'],
                    'banco' => $pago['banco'],
                ], $pagos),
                function (Comprobante $comprobante) use ($datos, $establecimiento, $contribuyente, $anioDesde, $anioHasta, $direccionLocal, &$permiso): void {
                    $permiso = PermisoFuncionamiento::query()->create([
                        'comprobante_id' => $comprobante->getKey(),
                        'establecimiento_id' => $establecimiento->getKey(),
                        'concepto' => filled($datos['concepto'] ?? null) ? trim((string) $datos['concepto']) : self::CONCEPTO_POR_DEFECTO,
                        'anio_desde' => $anioDesde,
                        'anio_hasta' => $anioHasta,
                        'direccion_local' => $direccionLocal !== ''
                            ? $direccionLocal
                            : (string) ($establecimiento->direccion ?? $contribuyente->direccion ?? ''),
                    ]);
                },
            );
        } catch (ValidationException $excepcion) {
            throw new DomainException((string) collect($excepcion->errors())->flatten()->first(), previous: $excepcion);
        }

        return $permiso->refresh();
    }

    /**
     * Suma de las formas de pago en centavos, para mostrar el cuadre en pantalla (RF-23).
     *
     * @param  array<array-key, array<string, mixed>>|null  $pagos
     */
    public static function sumarPagosCentavos(?array $pagos): int
    {
        $centavos = 0;

        foreach ($pagos ?? [] as $pago) {
            $centavos += self::aCentavosOCero($pago['valor'] ?? null);
        }

        return $centavos;
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $pagos
     * @return list<array{forma_pago: string, centavos: int, numero_documento: ?string, banco: ?string}>
     */
    private function normalizarPagos(array $pagos): array
    {
        $resultado = [];

        foreach ($pagos as $pago) {
            $valor = $pago['valor'] ?? null;

            if ($valor === null || trim((string) $valor) === '') {
                continue;
            }

            $centavos = self::aCentavos($valor);

            if ($centavos === null) {
                throw new DomainException('Cada forma de pago debe ser un valor positivo con máximo dos decimales.');
            }

            if ($centavos === 0) {
                continue;
            }

            $formaPago = (string) ($pago['forma_pago'] ?? '');

            if (! array_key_exists($formaPago, self::FORMAS_PAGO)) {
                throw new DomainException("La forma de pago \"{$formaPago}\" no es válida.");
            }

            $resultado[] = [
                'forma_pago' => $formaPago,
                'centavos' => $centavos,
                'numero_documento' => filled($pago['numero_documento'] ?? null) ? trim((string) $pago['numero_documento']) : null,
                'banco' => filled($pago['banco'] ?? null) ? trim((string) $pago['banco']) : null,
            ];
        }

        if ($resultado === []) {
            throw new DomainException('Registra al menos una forma de pago.');
        }

        return $resultado;
    }

    /**
     * Convierte un monto escrito ("25", "25.5", "25,50") a centavos sin pasar por float.
     * Devuelve null si el formato no es válido (negativos, letras o más de dos decimales).
     */
    public static function aCentavos(mixed $valor): ?int
    {
        $texto = str_replace(',', '.', trim((string) $valor));

        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $texto)) {
            return null;
        }

        [$unidades, $fraccion] = array_pad(explode('.', $texto, 2), 2, '');

        return ((int) $unidades * 100) + (int) str_pad($fraccion, 2, '0', STR_PAD_RIGHT);
    }

    public static function aCentavosOCero(mixed $valor): int
    {
        return self::aCentavos($valor) ?? 0;
    }

    public static function aTexto(int $centavos): string
    {
        return sprintf('%s%d.%02d', $centavos < 0 ? '-' : '', intdiv(abs($centavos), 100), abs($centavos) % 100);
    }
}
