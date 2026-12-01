<?php

namespace Tests\Unit;

use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\LiquidacionDetalle;
use App\Models\Perfil;
use App\Models\PuntoEmision;
use App\Models\Predio;
use App\Models\User;
use App\Services\EstadoCuentaPredialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstadoCuentaPredialServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_only_unpaid_years_for_active_predios_and_active_predial_receipts(): void
    {
        $this->travelTo('2026-11-30 12:00:00');
        $contribuyente = $this->crearContribuyente();
        $predio = $this->crearPredio($contribuyente);
        $usuario = $this->crearUsuario();
        $puntoEmision = $this->crearPuntoEmision();

        $this->crearDetalle($this->crearComprobante($contribuyente, $usuario, $puntoEmision, 'PREDIAL', 'A', 1), $predio, 2024);
        $this->crearDetalle($this->crearComprobante($contribuyente, $usuario, $puntoEmision, 'PREDIAL', 'X', 2), $predio, 2025);
        $this->crearDetalle($this->crearComprobante($contribuyente, $usuario, $puntoEmision, 'SOLVENCIA', 'A', 3), $predio, 2026);

        $resultado = app(EstadoCuentaPredialService::class)->adeuda($contribuyente);

        $this->assertSame(['adeuda' => true, 'anios' => [2025, 2026]], $resultado);
        $this->assertSame([2025, 2026], app(EstadoCuentaPredialService::class)->aniosAdeudadosParaPredio($predio));
    }

    public function test_reports_no_debt_when_all_years_have_active_predial_receipts(): void
    {
        $this->travelTo('2026-11-30 12:00:00');
        $contribuyente = $this->crearContribuyente();
        $predio = $this->crearPredio($contribuyente, '2026-01-01');
        $usuario = $this->crearUsuario();
        $puntoEmision = $this->crearPuntoEmision();
        $comprobante = $this->crearComprobante($contribuyente, $usuario, $puntoEmision, 'PREDIAL', 'A', 1);

        $this->crearDetalle($comprobante, $predio, 2026);

        $resultado = app(EstadoCuentaPredialService::class)->adeuda($contribuyente);

        $this->assertSame(['adeuda' => false, 'anios' => []], $resultado);
    }

    private function crearContribuyente(): Contribuyente
    {
        return Contribuyente::query()->create([
            'pais_origen' => 'Ecuador',
            'tipo_contribuyente' => 'PERSONA_NATURAL',
            'tipo_identificacion' => 'CEDULA',
            'identificacion' => '0000000001',
            'razon_social' => 'Contribuyente de prueba',
            'telefono' => '0000000000',
            'estado' => 'ACTIVO',
        ]);
    }

    private function crearPredio(Contribuyente $contribuyente, string $fechaInicio = '2024-01-01'): Predio
    {
        return Predio::query()->create([
            'contribuyente_id' => $contribuyente->getKey(),
            'codigo_catastral' => 'CAT-PRUEBA-001',
            'fecha_inicio_contribucion' => $fechaInicio,
            'zona' => 'URBANA',
            'ubicacion' => 'Ubicación ficticia',
            'avaluo_actual' => '5000.00',
            'estado' => 'ACTIVO',
        ]);
    }

    private function crearUsuario(): User
    {
        $perfil = Perfil::query()->create(['nombre' => 'RECAUDADOR']);

        return User::query()->create([
            'perfil_id' => $perfil->getKey(),
            'nombres' => 'Recaudador de prueba',
            'correo' => 'recaudador@example.test',
            'password_hash' => 'clave-de-prueba',
            'estado' => 'ACTIVO',
        ]);
    }

    private function crearPuntoEmision(): PuntoEmision
    {
        return PuntoEmision::query()->create([
            'establecimiento_codigo' => '001',
            'punto_codigo' => '001',
            'secuencia_actual' => 0,
        ]);
    }

    private function crearComprobante(
        Contribuyente $contribuyente,
        User $usuario,
        PuntoEmision $puntoEmision,
        string $tipo,
        string $estado,
        int $secuencial,
    ): Comprobante {
        return Comprobante::query()->create([
            'tipo' => $tipo,
            'punto_emision_id' => $puntoEmision->getKey(),
            'secuencial' => str_pad((string) $secuencial, 9, '0', STR_PAD_LEFT),
            'fecha_emision' => '2026-11-30',
            'contribuyente_id' => $contribuyente->getKey(),
            'usuario_id' => $usuario->getKey(),
            'valor_total' => '1.25',
            'estado' => $estado,
        ]);
    }

    private function crearDetalle(Comprobante $comprobante, Predio $predio, int $anio): LiquidacionDetalle
    {
        return LiquidacionDetalle::query()->create([
            'comprobante_id' => $comprobante->getKey(),
            'predio_id' => $predio->getKey(),
            'anio_fiscal' => $anio,
            'avaluo' => '5000.00',
            'subtotal' => '0.75',
            'porcentaje_descuento' => '0.00',
            'valor_descuento' => '0.00',
            'total_base' => '0.75',
            'intereses' => '0.00',
            'multa' => '0.00',
            'gastos_administrativos' => '0.50',
            'total' => '1.25',
        ]);
    }
}
