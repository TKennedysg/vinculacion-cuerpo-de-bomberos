<?php

namespace Tests\Unit;

use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\Perfil;
use App\Models\PuntoEmision;
use App\Models\User;
use App\Services\ArqueoCajaService;
use App\Services\CorteCajaService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorteCajaServiceTest extends TestCase
{
    use RefreshDatabase;

    private int $secuencial = 0;

    public function test_daily_cut_groups_by_item_with_sequence_range_and_ignores_cancelled_totals(): void
    {
        $recaudador = $this->crearUsuario('uno@example.test');
        $otro = $this->crearUsuario('dos@example.test');

        $this->crearCobro($recaudador, 'PERMISO', 'A', [['EFECTIVO', '25.00']]);
        $this->crearCobro($recaudador, 'PERMISO', 'X', [['EFECTIVO', '40.00']]);
        $this->crearCobro($recaudador, 'PERMISO', 'A', [['EFECTIVO', '5.00'], ['TRANSFERENCIA', '10.00', 'TRX-9', 'Banco Pichincha']]);
        $this->crearCobro($recaudador, 'SOLVENCIA', 'A', [['EFECTIVO', '10.00']]);
        $this->crearCobro($otro, 'PREDIAL', 'A', [['EFECTIVO', '100.00']]);
        app(ArqueoCajaService::class)->registrar($recaudador, now()->toDateString(), ['B20' => 2], $recaudador);

        $corte = app(CorteCajaService::class)->porRecaudador($recaudador, now()->toDateString());

        $this->assertSame(4, $corte['emitidos']);
        $this->assertSame(1, $corte['anulados']);
        $this->assertSame('50.00', $corte['total']);
        $this->assertSame('40.00', $corte['total_efectivo']);

        $permisos = collect($corte['rubros'])->firstWhere('tipo', 'PERMISO');
        $this->assertSame('001-001', $permisos['serie']);
        $this->assertSame('000000001', $permisos['desde']);
        $this->assertSame('000000003', $permisos['hasta']);
        $this->assertSame(3, $permisos['emitidos']);
        $this->assertSame(1, $permisos['anulados']);
        $this->assertSame('40.00', $permisos['total']);
        $this->assertSame('30.00', $permisos['efectivo']);

        $this->assertSame('40.00', $corte['arqueo']['total_contado']);
        $this->assertSame('0.00', $corte['arqueo']['diferencia']);
    }

    public function test_consolidated_cut_adds_all_collectors_deducts_credit_and_lists_bank_documents(): void
    {
        $uno = $this->crearUsuario('uno@example.test');
        $dos = $this->crearUsuario('dos@example.test');

        $this->crearCobro($uno, 'PERMISO', 'A', [['EFECTIVO', '20.00'], ['CREDITO', '30.00']]);
        $this->crearCobro($dos, 'PREDIAL', 'A', [['DEPOSITO', '12.50', 'DEP-77', 'BanEcuador']]);
        $this->crearCobro($dos, 'SOLVENCIA', 'A', [['CHEQUE_CERTIFICADO', '10.00', 'CH-001', 'Banco del Pacífico']]);
        $this->crearCobro($dos, 'SOLVENCIA', 'X', [['EFECTIVO', '10.00']]);
        $this->crearCobro($uno, 'PERMISO', 'A', [['EFECTIVO', '999.00']], now()->subDays(10)->toDateString());

        $consolidado = app(CorteCajaService::class)->consolidado(now()->subDay()->toDateString(), now()->toDateString());

        $this->assertSame('72.50', $consolidado['total_bruto']);
        $this->assertSame('30.00', $consolidado['ventas_credito']);
        $this->assertSame('42.50', $consolidado['total_neto']);
        $this->assertSame('20.00', $consolidado['total_efectivo']);
        $this->assertSame(1, $consolidado['anulados']);
        $this->assertCount(2, $consolidado['recaudadores']);
        $this->assertCount(3, $consolidado['rubros']);
        $this->assertCount(2, $consolidado['documentos']);
        $this->assertSame(['DEP-77', 'CH-001'], array_column($consolidado['documentos'], 'numero_documento'));
        $this->assertSame('Contribuyente de prueba', $consolidado['documentos'][0]['contribuyente']);
    }

    public function test_rejects_an_inverted_period_and_invalid_dates(): void
    {
        $servicio = app(CorteCajaService::class);

        try {
            $servicio->consolidado('2026-12-03', '2026-12-01');
            $this->fail('Se esperaba una excepción por periodo invertido.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('no puede ser mayor', $excepcion->getMessage());
        }

        $this->expectException(DomainException::class);

        $servicio->porRecaudador($this->crearUsuario('uno@example.test'), '2026-02-31');
    }

    private function crearUsuario(string $correo): User
    {
        $punto = PuntoEmision::query()->firstOrCreate(
            ['establecimiento_codigo' => '001', 'punto_codigo' => '001'],
            ['secuencia_actual' => 0],
        );

        return User::query()->create([
            'perfil_id' => Perfil::query()->firstOrCreate(['nombre' => 'RECAUDADOR'])->id,
            'nombres' => "Recaudador {$correo}",
            'correo' => $correo,
            'password_hash' => 'Password1!',
            'punto_emision_id' => $punto->id,
            'estado' => 'ACTIVO',
        ]);
    }

    /**
     * @param  list<array<int, string>>  $pagos  [forma, valor, numero_documento?, banco?]
     */
    private function crearCobro(User $usuario, string $tipo, string $estado, array $pagos, ?string $fecha = null): Comprobante
    {
        $this->secuencial++;

        $contribuyente = Contribuyente::query()->firstOrCreate(
            ['identificacion' => '1300000000'],
            [
                'pais_origen' => 'Ecuador',
                'tipo_contribuyente' => 'NATURAL',
                'tipo_identificacion' => 'CEDULA',
                'razon_social' => 'Contribuyente de prueba',
                'telefono' => '0999999999',
                'estado' => 'ACTIVO',
            ],
        );

        $comprobante = Comprobante::query()->create([
            'tipo' => $tipo,
            'punto_emision_id' => $usuario->punto_emision_id,
            'secuencial' => str_pad((string) $this->secuencial, 9, '0', STR_PAD_LEFT),
            'fecha_emision' => $fecha ?? now()->toDateString(),
            'contribuyente_id' => $contribuyente->id,
            'usuario_id' => $usuario->id,
            'valor_total' => number_format(array_sum(array_map(fn (array $pago): float => (float) $pago[1], $pagos)), 2, '.', ''),
            'estado' => $estado,
        ]);

        foreach ($pagos as $pago) {
            $comprobante->formasPago()->create([
                'forma_pago' => $pago[0],
                'valor' => $pago[1],
                'numero_documento' => $pago[2] ?? null,
                'banco' => $pago[3] ?? null,
            ]);
        }

        return $comprobante;
    }
}
