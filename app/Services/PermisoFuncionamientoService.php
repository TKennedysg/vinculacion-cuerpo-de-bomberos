<?php

namespace App\Services;

use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\Establecimiento;
use App\Models\PermisoFuncionamiento;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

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
     * Formas de pago del RF-22.
     *
     * TODO(Leo): reemplazar por el modal FormaPago y RegistroCobroService del Módulo 4 cuando estén listos.
     *
     * @var array<string, string>
     */
    public const FORMAS_PAGO = [
        'EFECTIVO' => 'Efectivo',
        'DEPOSITO' => 'Depósito',
        'CREDITO' => 'Crédito',
        'TRANSFERENCIA' => 'Transferencia',
        'CHEQUE_CERTIFICADO' => 'Cheque certificado',
        'PERMUTA' => 'Permuta',
        'TARJETA_DEBITO' => 'Tarjeta de débito',
        'TARJETA_CREDITO' => 'Tarjeta de crédito',
        'NOTA_CREDITO' => 'Nota de crédito',
    ];

    public function __construct(private SecuenciaTesoreriaService $secuencias) {}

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

        $valorCentavos = $this->aCentavos($datos['valor']);

        if ($valorCentavos <= 0) {
            throw new DomainException('El valor a cancelar debe ser mayor a $0.00.');
        }

        $pagos = $this->normalizarPagos($datos['pagos'] ?? []);
        $sumaCentavos = array_sum(array_column($pagos, 'centavos'));

        if ($sumaCentavos !== $valorCentavos) {
            throw new DomainException(sprintf(
                'Las formas de pago suman $%s y el valor a cancelar es $%s. La diferencia debe ser $0.00.',
                $this->aTexto($sumaCentavos),
                $this->aTexto($valorCentavos),
            ));
        }

        return DB::transaction(function () use ($datos, $usuario, $puntoEmision, $anioDesde, $anioHasta, $valorCentavos, $pagos): PermisoFuncionamiento {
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

            $secuencia = $this->secuencias->siguienteParaComprobante($puntoEmision);

            $comprobante = Comprobante::query()->create([
                'tipo' => self::TIPO_COMPROBANTE,
                'punto_emision_id' => $secuencia['punto_emision_id'],
                'secuencial' => $secuencia['secuencial'],
                'fecha_emision' => now()->toDateString(),
                'contribuyente_id' => $contribuyente->getKey(),
                'usuario_id' => $usuario->getKey(),
                'valor_total' => $this->aTexto($valorCentavos),
                'observacion' => filled($datos['observacion'] ?? null) ? trim((string) $datos['observacion']) : 'SIN NOVEDAD',
                'estado' => 'A',
            ]);

            foreach ($pagos as $pago) {
                $comprobante->formasPago()->create([
                    'forma_pago' => $pago['forma_pago'],
                    'valor' => $this->aTexto($pago['centavos']),
                    'numero_documento' => $pago['numero_documento'],
                    'banco' => $pago['banco'],
                ]);
            }

            $direccionLocal = trim((string) ($datos['direccion_local'] ?? ''));

            return PermisoFuncionamiento::query()->create([
                'comprobante_id' => $comprobante->getKey(),
                'establecimiento_id' => $establecimiento->getKey(),
                'concepto' => filled($datos['concepto'] ?? null) ? trim((string) $datos['concepto']) : self::CONCEPTO_POR_DEFECTO,
                'anio_desde' => $anioDesde,
                'anio_hasta' => $anioHasta,
                'direccion_local' => $direccionLocal !== ''
                    ? $direccionLocal
                    : (string) ($establecimiento->direccion ?? $contribuyente->direccion ?? ''),
            ]);
        });
    }

    /**
     * Suma de las formas de pago, en dólares, para mostrar el cuadre en pantalla (RF-23).
     *
     * @param  array<array-key, array<string, mixed>>|null  $pagos
     */
    public static function sumarPagos(?array $pagos): float
    {
        $centavos = 0;

        foreach ($pagos ?? [] as $pago) {
            $centavos += (int) round(((float) str_replace(',', '.', (string) ($pago['valor'] ?? 0))) * 100);
        }

        return $centavos / 100;
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $pagos
     * @return list<array{forma_pago: string, centavos: int, numero_documento: ?string, banco: ?string}>
     */
    private function normalizarPagos(array $pagos): array
    {
        $resultado = [];

        foreach ($pagos as $pago) {
            $centavos = $this->aCentavos($pago['valor'] ?? 0);

            if ($centavos === 0) {
                continue;
            }

            if ($centavos < 0) {
                throw new DomainException('Las formas de pago no pueden tener valores negativos.');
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

    private function aCentavos(mixed $valor): int
    {
        return (int) round(((float) str_replace(',', '.', (string) $valor)) * 100);
    }

    private function aTexto(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }
}
