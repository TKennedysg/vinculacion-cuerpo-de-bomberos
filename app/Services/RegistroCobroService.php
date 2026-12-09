<?php

namespace App\Services;

use App\Models\Comprobante;
use App\Models\PuntoEmision;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistroCobroService
{
    /** @var array<string, string> */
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

    public function __construct(private SecuenciaTesoreriaService $secuenciaService) {}

    /**
     * @param  array{tipo: string, fecha_emision: string, contribuyente_id: int|null, usuario_id: int, valor_total: string, observacion?: string|null}  $datosComprobante
     * @param  list<array{forma_pago: string, valor: string, numero_documento?: string|null, banco?: string|null}>  $formasPago
     * @param  Closure(Comprobante): void  $guardarDetalle
     */
    public function registrar(
        PuntoEmision $puntoEmision,
        array $datosComprobante,
        array $formasPago,
        Closure $guardarDetalle,
    ): Comprobante {
        $reglas = [
            'comprobante' => ['required', 'array:tipo,fecha_emision,contribuyente_id,usuario_id,valor_total,observacion'],
            'comprobante.tipo' => ['required', 'string', Rule::in(['PREDIAL', 'SOLVENCIA', 'PERMISO'])],
            'comprobante.fecha_emision' => ['required', 'date'],
            'comprobante.contribuyente_id' => ['nullable', 'integer', 'exists:contribuyente,id'],
            'comprobante.usuario_id' => ['required', 'integer', 'exists:usuario,id'],
            'comprobante.valor_total' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'comprobante.observacion' => ['nullable', 'string'],
            'formasPago' => ['required', 'array', 'min:1'],
            'formasPago.*' => ['required', 'array:forma_pago,valor,numero_documento,banco'],
            'formasPago.*.forma_pago' => ['required', 'string', Rule::in(array_keys(self::FORMAS_PAGO))],
            'formasPago.*.valor' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'formasPago.*.numero_documento' => ['nullable', 'string', 'max:255'],
            'formasPago.*.banco' => ['nullable', 'string', 'max:255'],
        ];

        foreach ($formasPago as $indice => $formaPago) {
            if (! is_array($formaPago) || ! is_string($formaPago['forma_pago'] ?? null)) {
                continue;
            }

            foreach (self::camposObligatoriosPorFormaPago($formaPago['forma_pago']) as $campo) {
                $reglas["formasPago.{$indice}.{$campo}"] = ['required', 'string', 'max:255'];
            }
        }

        $datosValidados = Validator::make([
            'comprobante' => $datosComprobante,
            'formasPago' => $formasPago,
        ], $reglas, [
            'comprobante.tipo.in' => 'El tipo de comprobante no es válido.',
            'comprobante.fecha_emision.required' => 'La fecha de emisión es obligatoria.',
            'comprobante.usuario_id.exists' => 'El usuario indicado no existe.',
            'comprobante.valor_total.gt' => 'El valor total debe ser mayor que cero.',
            'comprobante.valor_total.decimal' => 'El valor total debe tener máximo dos decimales.',
            'formasPago.required' => 'Agrega al menos una forma de pago.',
            'formasPago.min' => 'Agrega al menos una forma de pago.',
            'formasPago.*.forma_pago.required' => 'Selecciona una forma de pago válida.',
            'formasPago.*.valor.gt' => 'Cada forma de pago debe tener un valor mayor que cero.',
            'formasPago.*.valor.decimal' => 'Cada valor debe tener máximo dos decimales.',
        ])->validate();

        $datos = $datosValidados['comprobante'];
        $formasValidadas = array_map(fn (array $formaPago): array => [
            'forma_pago' => $formaPago['forma_pago'],
            'valor' => $this->normalizarMonto($formaPago['valor']),
            'numero_documento' => $this->valorOpcional($formaPago['numero_documento'] ?? null),
            'banco' => $this->valorOpcional($formaPago['banco'] ?? null),
        ], $datosValidados['formasPago']);

        $totalEnCentavos = $this->montoEnCentavos($datos['valor_total']);
        $sumaEnCentavos = array_sum(array_map(
            fn (array $formaPago): int => $this->montoEnCentavos($formaPago['valor']),
            $formasValidadas,
        ));

        if ($sumaEnCentavos !== $totalEnCentavos) {
            throw ValidationException::withMessages([
                'formasPago' => 'La suma de las formas de pago debe coincidir exactamente con el valor total.',
            ]);
        }

        return DB::transaction(function () use ($puntoEmision, $datos, $formasValidadas, $guardarDetalle): Comprobante {
            $secuencia = $this->secuenciaService->siguienteParaComprobante($puntoEmision);

            $comprobante = Comprobante::query()->create([
                'tipo' => $datos['tipo'],
                'punto_emision_id' => $secuencia['punto_emision_id'],
                'secuencial' => $secuencia['secuencial'],
                'fecha_emision' => $datos['fecha_emision'],
                'contribuyente_id' => $datos['contribuyente_id'] ?? null,
                'usuario_id' => $datos['usuario_id'],
                'valor_total' => $this->normalizarMonto($datos['valor_total']),
                'observacion' => $datos['observacion'] ?? null,
                'estado' => 'A',
            ]);

            $guardarDetalle($comprobante);
            $comprobante->formasPago()->createMany($formasValidadas);

            return $comprobante->load([
                'puntoEmision',
                'contribuyente',
                'usuario',
                'formasPago',
                'liquidaciones.predio',
                'permiso.establecimiento',
                'certificado.tipoTramite',
                'certificado.predios',
            ]);
        });
    }

    /**
     * @return array<string, string>
     */
    public static function opcionesFormaPago(): array
    {
        return self::FORMAS_PAGO;
    }

    public static function etiquetaFormaPago(string $codigo): string
    {
        return self::FORMAS_PAGO[$codigo] ?? $codigo;
    }

    /**
     * @return list<'numero_documento'|'banco'>
     */
    public static function camposObligatoriosPorFormaPago(string $codigo): array
    {
        // TODO(regla-pendiente): confirmar con Bomberos qué formas requieren banco y número de documento.
        return [];
    }

    private function montoEnCentavos(string $monto): int
    {
        [$unidades, $fraccion] = array_pad(explode('.', $monto, 2), 2, '');

        return ((int) $unidades * 100) + (int) str_pad($fraccion, 2, '0', STR_PAD_RIGHT);
    }

    private function normalizarMonto(string $monto): string
    {
        [$unidades, $fraccion] = array_pad(explode('.', $monto, 2), 2, '');

        return $unidades.'.'.str_pad($fraccion, 2, '0', STR_PAD_RIGHT);
    }

    private function valorOpcional(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
