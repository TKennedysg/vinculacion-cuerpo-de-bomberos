<?php

namespace Tests\Feature\Services;

use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\Perfil;
use App\Models\Predio;
use App\Models\PuntoEmision;
use App\Models\User;
use App\Services\RegistroCobroService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class RegistroCobroServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registers_receipt_detail_and_payment_forms_with_one_sequence(): void
    {
        [$puntoEmision, $usuario] = $this->crearContexto();
        $contribuyente = $this->crearContribuyente();
        $predio = $this->crearPredio($contribuyente);

        $comprobante = app(RegistroCobroService::class)->registrar(
            $puntoEmision,
            [
                'tipo' => 'PREDIAL',
                'fecha_emision' => '2026-12-01',
                'contribuyente_id' => $contribuyente->id,
                'usuario_id' => $usuario->id,
                'valor_total' => '1.25',
                'observacion' => 'SIN NOVEDAD',
            ],
            [
                ['forma_pago' => 'EFECTIVO', 'valor' => '1.20'],
                ['forma_pago' => 'DEPOSITO', 'valor' => '0.05', 'numero_documento' => 'DEP-1', 'banco' => 'Banco de prueba'],
            ],
            function (Comprobante $comprobante) use ($predio): void {
                $comprobante->liquidaciones()->create([
                    'predio_id' => $predio->id,
                    'anio_fiscal' => 2026,
                    'avaluo' => '5000.00',
                    'subtotal' => '1.25',
                    'valor_descuento' => '0.00',
                    'total_base' => '1.25',
                    'intereses' => '0.00',
                    'multa' => '0.00',
                    'gastos_administrativos' => '0.00',
                    'total' => '1.25',
                ]);
            },
        );

        $this->assertModelExists($comprobante);
        $this->assertSame('000000001', $comprobante->secuencial);
        $this->assertSame(2, $comprobante->formasPago->count());
        $this->assertSame(1, $comprobante->liquidaciones->count());
        $this->assertDatabaseHas('punto_emision', [
            'id' => $puntoEmision->id,
            'secuencia_actual' => 1,
        ]);
        $this->assertDatabaseCount('comprobante_pago', 2);
        $this->assertDatabaseCount('liquidacion_detalle', 1);
    }

    public function test_rejects_unbalanced_payments_without_advancing_the_sequence(): void
    {
        [$puntoEmision, $usuario] = $this->crearContexto();
        $error = null;

        try {
            app(RegistroCobroService::class)->registrar(
                $puntoEmision,
                [
                    'tipo' => 'SOLVENCIA',
                    'fecha_emision' => '2026-12-01',
                    'contribuyente_id' => null,
                    'usuario_id' => $usuario->id,
                    'valor_total' => '10.00',
                ],
                [['forma_pago' => 'EFECTIVO', 'valor' => '9.99']],
                function (Comprobante $comprobante): void {},
            );
        } catch (ValidationException $exception) {
            $error = $exception;
        }

        $this->assertInstanceOf(ValidationException::class, $error);
        $this->assertDatabaseCount('comprobante', 0);
        $this->assertDatabaseCount('comprobante_pago', 0);
        $this->assertDatabaseHas('punto_emision', [
            'id' => $puntoEmision->id,
            'secuencia_actual' => 0,
        ]);
    }

    public function test_rolls_back_receipt_sequence_payments_and_detail_when_detail_save_fails(): void
    {
        [$puntoEmision, $usuario] = $this->crearContexto();
        $contribuyente = $this->crearContribuyente();
        $predio = $this->crearPredio($contribuyente);
        $error = null;

        try {
            app(RegistroCobroService::class)->registrar(
                $puntoEmision,
                [
                    'tipo' => 'PREDIAL',
                    'fecha_emision' => '2026-12-01',
                    'contribuyente_id' => $contribuyente->id,
                    'usuario_id' => $usuario->id,
                    'valor_total' => '1.25',
                ],
                [['forma_pago' => 'EFECTIVO', 'valor' => '1.25']],
                function (Comprobante $comprobante) use ($predio): void {
                    $comprobante->liquidaciones()->create([
                        'predio_id' => $predio->id,
                        'anio_fiscal' => 2026,
                        'avaluo' => '5000.00',
                        'subtotal' => '1.25',
                        'total_base' => '1.25',
                        'total' => '1.25',
                    ]);

                    throw new RuntimeException('No se pudo guardar el detalle.');
                },
            );
        } catch (RuntimeException $exception) {
            $error = $exception;
        }

        $this->assertInstanceOf(RuntimeException::class, $error);
        $this->assertDatabaseCount('comprobante', 0);
        $this->assertDatabaseCount('comprobante_pago', 0);
        $this->assertDatabaseCount('liquidacion_detalle', 0);
        $this->assertDatabaseHas('punto_emision', [
            'id' => $puntoEmision->id,
            'secuencia_actual' => 0,
        ]);
    }

    /**
     * @return array{0: PuntoEmision, 1: User}
     */
    private function crearContexto(): array
    {
        $puntoEmision = PuntoEmision::query()->create([
            'establecimiento_codigo' => '001',
            'punto_codigo' => '007',
            'secuencia_actual' => 0,
        ]);
        $perfil = Perfil::query()->create(['nombre' => 'RECAUDADOR']);
        $usuario = User::query()->create([
            'perfil_id' => $perfil->id,
            'nombres' => 'Recaudador de prueba',
            'correo' => 'recaudador@example.test',
            'password_hash' => 'password',
            'punto_emision_id' => $puntoEmision->id,
            'estado' => 'ACTIVO',
        ]);

        return [$puntoEmision, $usuario];
    }

    private function crearContribuyente(): Contribuyente
    {
        return Contribuyente::query()->create([
            'pais_origen' => 'Ecuador',
            'tipo_contribuyente' => 'NATURAL',
            'tipo_identificacion' => 'CEDULA',
            'identificacion' => '1300000001',
            'razon_social' => 'Contribuyente de prueba',
            'telefono' => '0000000000',
            'estado' => 'ACTIVO',
        ]);
    }

    private function crearPredio(Contribuyente $contribuyente): Predio
    {
        return Predio::query()->create([
            'contribuyente_id' => $contribuyente->id,
            'codigo_catastral' => 'TEST-001',
            'zona' => 'URBANA',
            'ubicacion' => 'Predio ficticio para pruebas',
            'avaluo_actual' => '5000.00',
            'estado' => 'ACTIVO',
        ]);
    }
}
