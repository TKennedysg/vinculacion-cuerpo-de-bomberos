<?php

namespace App\Services;

use App\Models\CertificadoSolvencia;
use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\Predio;
use App\Models\PuntoEmision;
use App\Models\TipoTramite;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Emisión de certificados de solvencia (RF-34 a RF-37).
 *
 * El cobro se registra con `RegistroCobroService` (Módulo 4) en una sola transacción:
 * comprobante + formas de pago + certificado + predios. Los montos se manejan en centavos.
 */
class CertificadoSolvenciaService
{
    public const VALOR = '10.00';

    /** @var array<int, string> */
    public const ESTADOS_CERTIFICABLES = ['ACTIVO', 'INACTIVO'];

    public function __construct(private readonly RegistroCobroService $registroCobro) {}

    /**
     * @param  array{
     *     contribuyente_id: int,
     *     tipo_tramite_id: int,
     *     descripcion_tramite: string,
     *     a_favor_de: string,
     *     predio_ids: array<int, int|string>,
     *     punto_emision_id: int,
     *     usuario_id: int,
     *     observacion?: ?string
     * }  $datos
     * @param  array<int, array{forma_pago: string, valor: string|float, numero_documento?: ?string, banco?: ?string}>  $formasPago
     */
    public function emitir(array $datos, array $formasPago): CertificadoSolvencia
    {
        $contribuyente = Contribuyente::query()->find($datos['contribuyente_id'] ?? null);

        if (! $contribuyente) {
            throw new InvalidArgumentException('El contribuyente seleccionado no existe.');
        }

        $tipoTramite = TipoTramite::query()->find($datos['tipo_tramite_id'] ?? null);

        if (! $tipoTramite) {
            throw new InvalidArgumentException('El tipo de trámite seleccionado no existe.');
        }

        $descripcion = trim((string) ($datos['descripcion_tramite'] ?? ''));
        $aFavorDe = trim((string) ($datos['a_favor_de'] ?? ''));

        if ($descripcion === '' || $aFavorDe === '') {
            throw new InvalidArgumentException('La descripción del trámite y el beneficiario son obligatorios.');
        }

        $predios = $this->resolverPredios($contribuyente, $datos['predio_ids'] ?? []);
        $formasNormalizadas = $this->validarFormasPago($formasPago);

        $puntoEmision = PuntoEmision::query()->find($datos['punto_emision_id'] ?? null);

        if (! $puntoEmision) {
            throw new InvalidArgumentException('El punto de emisión no existe.');
        }

        $certificado = null;

        try {
            $this->registroCobro->registrar(
                $puntoEmision,
                [
                    'tipo' => 'SOLVENCIA',
                    'fecha_emision' => now()->toDateString(),
                    'contribuyente_id' => (int) $contribuyente->getKey(),
                    'usuario_id' => (int) ($datos['usuario_id'] ?? 0),
                    'valor_total' => self::VALOR,
                    'observacion' => $this->normalizarObservacion($datos['observacion'] ?? null),
                ],
                $formasNormalizadas,
                function (Comprobante $comprobante) use ($tipoTramite, $descripcion, $aFavorDe, $predios, &$certificado): void {
                    $certificado = CertificadoSolvencia::query()->create([
                        'comprobante_id' => $comprobante->getKey(),
                        'tipo_tramite_id' => $tipoTramite->getKey(),
                        'descripcion_tramite' => $descripcion,
                        'a_favor_de' => $aFavorDe,
                        'leyenda' => $this->leyenda($tipoTramite),
                        'valor' => self::VALOR,
                    ]);

                    foreach ($predios as $predio) {
                        $certificado->predios()->create([
                            'codigo_catastral' => $predio->codigo_catastral,
                            'matricula' => $predio->matricula,
                        ]);
                    }
                },
            );
        } catch (ValidationException $excepcion) {
            throw new InvalidArgumentException((string) collect($excepcion->errors())->flatten()->first(), previous: $excepcion);
        }

        return $certificado->refresh()->load([
            'comprobante.puntoEmision',
            'comprobante.contribuyente',
            'comprobante.usuario',
            'comprobante.formasPago',
            'tipoTramite',
            'predios',
        ]);
    }

    public function leyenda(TipoTramite $tipoTramite): string
    {
        return 'La persona interesada podrá hacer uso de la presente Certificación únicamente para tramitación de: '.$tipoTramite->nombre;
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Predio>
     */
    private function resolverPredios(Contribuyente $contribuyente, array $ids): Collection
    {
        $ids = array_values(array_unique(array_map('intval', is_array($ids) ? $ids : [])));

        if ($ids === []) {
            throw new InvalidArgumentException('Debe seleccionar al menos un predio.');
        }

        $predios = Predio::query()
            ->where('contribuyente_id', $contribuyente->getKey())
            ->whereIn('estado', self::ESTADOS_CERTIFICABLES)
            ->whereIn('id', $ids)
            ->get();

        if ($predios->count() !== count($ids)) {
            throw new InvalidArgumentException('Los predios deben pertenecer al contribuyente y estar activos o inactivos.');
        }

        return $predios;
    }

    /**
     * Valida en centavos (sin float) que las formas de pago sumen exactamente el valor del certificado.
     *
     * @param  array<int, array{forma_pago: string, valor: string|float, numero_documento?: ?string, banco?: ?string}>  $formasPago
     * @return list<array{forma_pago: string, valor: string, numero_documento: ?string, banco: ?string}>
     */
    private function validarFormasPago(array $formasPago): array
    {
        if ($formasPago === []) {
            throw new InvalidArgumentException('Debe registrar al menos una forma de pago.');
        }

        $total = 0;
        $normalizadas = [];

        foreach ($formasPago as $forma) {
            $centavos = $this->aCentavos($forma['valor'] ?? null);

            if ($centavos === null || $centavos <= 0) {
                throw new InvalidArgumentException('Cada forma de pago debe tener un valor mayor a cero con máximo dos decimales.');
            }

            $total += $centavos;
            $normalizadas[] = [
                'forma_pago' => (string) ($forma['forma_pago'] ?? ''),
                'valor' => sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100),
                'numero_documento' => $forma['numero_documento'] ?? null,
                'banco' => $forma['banco'] ?? null,
            ];
        }

        if ($total !== $this->aCentavos(self::VALOR)) {
            throw new InvalidArgumentException('La suma de las formas de pago debe ser igual a $'.self::VALOR.'.');
        }

        return $normalizadas;
    }

    /**
     * Convierte un monto ("10", "10.5", "10.50") a centavos sin pasar por float; null si el formato no es válido.
     */
    private function aCentavos(mixed $valor): ?int
    {
        $texto = str_replace(',', '.', trim((string) $valor));

        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $texto)) {
            return null;
        }

        [$unidades, $fraccion] = array_pad(explode('.', $texto, 2), 2, '');

        return ((int) $unidades * 100) + (int) str_pad($fraccion, 2, '0', STR_PAD_RIGHT);
    }

    private function normalizarObservacion(?string $observacion): ?string
    {
        $observacion = trim((string) $observacion);

        return $observacion === '' ? null : $observacion;
    }
}
