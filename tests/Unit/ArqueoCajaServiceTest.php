<?php

namespace Tests\Unit;

use App\Models\Comprobante;
use App\Models\Perfil;
use App\Models\PuntoEmision;
use App\Models\User;
use App\Services\ArqueoCajaService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArqueoCajaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registers_the_count_and_compares_it_with_active_cash_payments(): void
    {
        $recaudador = $this->crearUsuario('RECAUDADOR', 'recaudador@example.test');
        $this->crearCobro($recaudador, 'A', [['EFECTIVO', '30.00'], ['TRANSFERENCIA', '10.00']]);
        $this->crearCobro($recaudador, 'X', [['EFECTIVO', '5.00']]);
        $this->crearCobro($recaudador, 'A', [['EFECTIVO', '99.00']], now()->subDay()->toDateString());

        $arqueo = app(ArqueoCajaService::class)->registrar(
            $recaudador,
            now()->toDateString(),
            ['B20' => 1, 'B5' => 2, 'M25' => 2],
            $recaudador,
        );

        $this->assertSame('30.50', $arqueo->total_contado);
        $this->assertSame('30.00', $arqueo->total_sistema);
        $this->assertSame('0.50', $arqueo->diferencia);
        $this->assertCount(count(ArqueoCajaService::DENOMINACIONES), $arqueo->detalles);
        $this->assertSame('10.00', $arqueo->detalles->firstWhere('denominacion', '5.00')->subtotal);
    }

    public function test_a_collector_cannot_register_the_count_of_another_collector(): void
    {
        $recaudador = $this->crearUsuario('RECAUDADOR', 'uno@example.test');
        $otro = $this->crearUsuario('RECAUDADOR', 'dos@example.test');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('propia caja');

        app(ArqueoCajaService::class)->registrar($otro, now()->toDateString(), ['B1' => 1], $recaudador);
    }

    public function test_an_administrator_can_register_the_count_of_a_collector(): void
    {
        $recaudador = $this->crearUsuario('RECAUDADOR', 'uno@example.test');
        $administrador = $this->crearUsuario('ADMINISTRADOR', 'admin@example.test');

        $arqueo = app(ArqueoCajaService::class)->registrar($recaudador, now()->toDateString(), ['M1' => 3], $administrador);

        $this->assertSame($recaudador->id, $arqueo->usuario_id);
        $this->assertSame('0.03', $arqueo->total_contado);
        $this->assertSame('0.03', $arqueo->diferencia);
    }

    public function test_rejects_negative_quantities_and_future_dates(): void
    {
        $recaudador = $this->crearUsuario('RECAUDADOR', 'uno@example.test');
        $servicio = app(ArqueoCajaService::class);

        try {
            $servicio->registrar($recaudador, now()->toDateString(), ['B10' => -1], $recaudador);
            $this->fail('Se esperaba una excepción por cantidad negativa.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('número entero', $excepcion->getMessage());
        }

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('fecha futura');

        $servicio->registrar($recaudador, now()->addDay()->toDateString(), ['B10' => 1], $recaudador);
    }

    private function crearUsuario(string $perfil, string $correo): User
    {
        $punto = PuntoEmision::query()->firstOrCreate(
            ['establecimiento_codigo' => '001', 'punto_codigo' => '001'],
            ['secuencia_actual' => 0],
        );

        return User::query()->create([
            'perfil_id' => Perfil::query()->firstOrCreate(['nombre' => $perfil])->id,
            'nombres' => "Usuario {$correo}",
            'correo' => $correo,
            'password_hash' => 'Password1!',
            'punto_emision_id' => $punto->id,
            'estado' => 'ACTIVO',
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $pagos
     */
    private function crearCobro(User $usuario, string $estado, array $pagos, ?string $fecha = null): Comprobante
    {
        static $secuencial = 0;
        $secuencial++;

        $comprobante = Comprobante::query()->create([
            'tipo' => 'PERMISO',
            'punto_emision_id' => $usuario->punto_emision_id,
            'secuencial' => str_pad((string) $secuencial, 9, '0', STR_PAD_LEFT),
            'fecha_emision' => $fecha ?? now()->toDateString(),
            'usuario_id' => $usuario->id,
            'valor_total' => number_format(array_sum(array_map(fn (array $pago): float => (float) $pago[1], $pagos)), 2, '.', ''),
            'estado' => $estado,
        ]);

        foreach ($pagos as [$forma, $valor]) {
            $comprobante->formasPago()->create(['forma_pago' => $forma, 'valor' => $valor]);
        }

        return $comprobante;
    }
}
