<?php

namespace Tests\Unit;

use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\Establecimiento;
use App\Models\Perfil;
use App\Models\PermisoFuncionamiento;
use App\Models\PuntoEmision;
use App\Models\User;
use App\Services\PermisoFuncionamientoService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermisoFuncionamientoServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_emits_a_permit_with_sequence_payment_and_comprobante(): void
    {
        [$usuario, $contribuyente, $establecimiento] = $this->escenario();

        $permiso = app(PermisoFuncionamientoService::class)->emitir([
            'contribuyente_id' => $contribuyente->id,
            'establecimiento_id' => $establecimiento->id,
            'anio_desde' => 2026,
            'anio_hasta' => 2026,
            'valor' => '25.50',
            'pagos' => [
                ['forma_pago' => 'EFECTIVO', 'valor' => '20.00'],
                ['forma_pago' => 'TRANSFERENCIA', 'valor' => '5.50', 'numero_documento' => 'TRX-1', 'banco' => 'Banco Pichincha'],
            ],
        ], $usuario);

        $comprobante = $permiso->comprobante;

        $this->assertSame('PERMISO', $comprobante->tipo);
        $this->assertSame('000000001', $comprobante->secuencial);
        $this->assertSame('A', $comprobante->estado);
        $this->assertSame('25.50', $comprobante->valor_total);
        $this->assertSame($usuario->id, $comprobante->usuario_id);
        $this->assertSame($contribuyente->id, $comprobante->contribuyente_id);
        $this->assertSame('SIN NOVEDAD', $comprobante->observacion);
        $this->assertCount(2, $comprobante->formasPago);
        $this->assertSame(PermisoFuncionamientoService::CONCEPTO_POR_DEFECTO, $permiso->concepto);
        $this->assertSame('Av. Principal y Calle 2', $permiso->direccion_local);
        $this->assertSame(1, PuntoEmision::query()->sole()->secuencia_actual);
    }

    public function test_rejects_payments_that_do_not_add_up_to_the_value(): void
    {
        [$usuario, $contribuyente, $establecimiento] = $this->escenario();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La diferencia debe ser $0.00');

        try {
            app(PermisoFuncionamientoService::class)->emitir([
                'contribuyente_id' => $contribuyente->id,
                'establecimiento_id' => $establecimiento->id,
                'anio_desde' => 2026,
                'anio_hasta' => 2026,
                'valor' => '25.00',
                'pagos' => [['forma_pago' => 'EFECTIVO', 'valor' => '20.00']],
            ], $usuario);
        } finally {
            $this->assertSame(0, Comprobante::query()->count());
            $this->assertSame(0, PuntoEmision::query()->sole()->secuencia_actual);
        }
    }

    public function test_rejects_a_taxpayer_with_passport(): void
    {
        [$usuario, , $establecimiento] = $this->escenario();
        $extranjero = $this->crearContribuyente('PASAPORTE', 'AB123456');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('RUC o cédula');

        app(PermisoFuncionamientoService::class)->emitir($this->datos($extranjero->id, $establecimiento->id), $usuario);
    }

    public function test_rejects_an_establishment_from_another_taxpayer_without_consuming_the_sequence(): void
    {
        [$usuario, , $establecimiento] = $this->escenario();
        $otro = $this->crearContribuyente('CEDULA', '1312345678');

        try {
            app(PermisoFuncionamientoService::class)->emitir($this->datos($otro->id, $establecimiento->id), $usuario);
            $this->fail('Se esperaba una excepción.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('no pertenece', $excepcion->getMessage());
        }

        $this->assertSame(0, PuntoEmision::query()->sole()->secuencia_actual);
        $this->assertSame(0, PermisoFuncionamiento::query()->count());
    }

    public function test_rejects_a_user_without_an_emission_point(): void
    {
        [$usuario, $contribuyente, $establecimiento] = $this->escenario();
        $usuario->update(['punto_emision_id' => null]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('punto de emisión');

        app(PermisoFuncionamientoService::class)->emitir($this->datos($contribuyente->id, $establecimiento->id), $usuario->refresh());
    }

    public function test_rejects_an_inverted_year_range(): void
    {
        [$usuario, $contribuyente, $establecimiento] = $this->escenario();

        $this->expectException(DomainException::class);

        app(PermisoFuncionamientoService::class)->emitir(
            [...$this->datos($contribuyente->id, $establecimiento->id), 'anio_desde' => 2027, 'anio_hasta' => 2025],
            $usuario,
        );
    }

    public function test_handles_amounts_in_exact_cents(): void
    {
        [$usuario, $contribuyente, $establecimiento] = $this->escenario();

        $permiso = app(PermisoFuncionamientoService::class)->emitir([
            ...$this->datos($contribuyente->id, $establecimiento->id),
            'valor' => '0.30',
            'pagos' => [['forma_pago' => 'EFECTIVO', 'valor' => '0.10'], ['forma_pago' => 'EFECTIVO', 'valor' => '0,20']],
        ], $usuario);

        $this->assertSame('0.30', $permiso->comprobante->valor_total);
        $this->assertSame(['0.10', '0.20'], $permiso->comprobante->formasPago->pluck('valor')->all());
    }

    public function test_rejects_amounts_with_more_than_two_decimals(): void
    {
        [$usuario, $contribuyente, $establecimiento] = $this->escenario();

        $this->expectException(DomainException::class);

        app(PermisoFuncionamientoService::class)->emitir([
            ...$this->datos($contribuyente->id, $establecimiento->id),
            'valor' => '15.005',
            'pagos' => [['forma_pago' => 'EFECTIVO', 'valor' => '15.005']],
        ], $usuario);
    }

    public function test_only_staff_can_issue_and_only_administrators_can_cancel(): void
    {
        [$recaudador, $contribuyente, $establecimiento] = $this->escenario();
        $administrador = $this->crearUsuario('ADMINISTRADOR', 'admin@example.test');
        $ciudadano = $this->crearUsuario('CONTRIBUYENTE', 'ciudadano@example.test');

        $permiso = app(PermisoFuncionamientoService::class)->emitir($this->datos($contribuyente->id, $establecimiento->id), $recaudador);

        $this->assertTrue($recaudador->can('create', PermisoFuncionamiento::class));
        $this->assertFalse($ciudadano->can('create', PermisoFuncionamiento::class));
        $this->assertFalse($recaudador->can('anular', $permiso));
        $this->assertTrue($administrador->can('anular', $permiso));
        $this->assertFalse($administrador->can('update', $permiso));
        $this->assertFalse($administrador->can('delete', $permiso));
    }

    /**
     * @return array{0: User, 1: Contribuyente, 2: Establecimiento}
     */
    private function escenario(): array
    {
        $usuario = $this->crearUsuario('RECAUDADOR', 'recaudador@example.test');
        $contribuyente = $this->crearContribuyente('RUC', '1391234567001');
        $establecimiento = Establecimiento::query()->create([
            'contribuyente_id' => $contribuyente->id,
            'tipo' => 'FIJO',
            'nombre' => 'Ferretería El Bombero',
            'direccion' => 'Av. Principal y Calle 2',
            'estado' => 'ACTIVO',
        ]);

        return [$usuario, $contribuyente, $establecimiento];
    }

    private function crearUsuario(string $perfil, string $correo): User
    {
        $punto = PuntoEmision::query()->firstOrCreate(
            ['establecimiento_codigo' => '001', 'punto_codigo' => '001'],
            ['secuencia_actual' => 0],
        );

        return User::query()->create([
            'perfil_id' => Perfil::query()->firstOrCreate(['nombre' => $perfil])->id,
            'nombres' => "Usuario {$perfil}",
            'correo' => $correo,
            'password_hash' => 'Password1!',
            'punto_emision_id' => $punto->id,
            'estado' => 'ACTIVO',
        ]);
    }

    private function crearContribuyente(string $tipoIdentificacion, string $identificacion): Contribuyente
    {
        return Contribuyente::query()->create([
            'pais_origen' => 'Ecuador',
            'tipo_contribuyente' => 'NATURAL',
            'tipo_identificacion' => $tipoIdentificacion,
            'identificacion' => $identificacion,
            'razon_social' => "Contribuyente {$identificacion}",
            'telefono' => '0999999999',
            'estado' => 'ACTIVO',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(int $contribuyenteId, int $establecimientoId): array
    {
        return [
            'contribuyente_id' => $contribuyenteId,
            'establecimiento_id' => $establecimientoId,
            'anio_desde' => 2026,
            'anio_hasta' => 2026,
            'valor' => '15.00',
            'pagos' => [['forma_pago' => 'EFECTIVO', 'valor' => '15.00']],
        ];
    }
}
