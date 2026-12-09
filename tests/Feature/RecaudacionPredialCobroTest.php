<?php

namespace Tests\Feature;

use App\Filament\Pages\RecaudacionPredial;
use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\Perfil;
use App\Models\Predio;
use App\Models\PuntoEmision;
use App\Models\User;
use App\Services\EstadoCuentaPredialService;
use App\Services\LiquidacionPredialService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * RF-18 y RF-24: la recaudación predial registra el cobro con RegistroCobroService.
 */
class RecaudacionPredialCobroTest extends TestCase
{
    use RefreshDatabase;

    public function test_collects_selected_years_and_registers_the_receipt(): void
    {
        [$usuario, $contribuyente, $predio] = $this->escenario();
        $anio = (int) now()->year;

        $pagina = Livewire::test(RecaudacionPredial::class)
            ->call('seleccionarContribuyente', $contribuyente->id)
            ->call('seleccionarPredio', $predio->id)
            ->call('agregarPeriodo', $anio - 1)
            ->call('agregarPeriodo', $anio)
            ->assertSee('001-001-000000001')
            ->call('cobrar')
            ->assertDispatched('abrir-forma-pago');

        $total = $this->totalCalculado($predio, [$anio - 1, $anio]);

        $pagina->call('registrarCobro', [['forma_pago' => 'EFECTIVO', 'valor' => $total, 'numero_documento' => null, 'banco' => null]])
            ->assertSet('aniosSeleccionados', [])
            ->assertSet('ultimoCobro.numero', '001-001-000000001');

        $comprobante = Comprobante::query()->sole();
        $this->assertSame('PREDIAL', $comprobante->tipo);
        $this->assertSame($total, $comprobante->valor_total);
        $this->assertSame($usuario->id, $comprobante->usuario_id);
        $this->assertCount(2, $comprobante->liquidaciones);
        $this->assertCount(1, $comprobante->formasPago);
        $this->assertNotContains($anio, app(EstadoCuentaPredialService::class)->aniosAdeudadosParaPredio($predio));
        $this->assertSame(1, PuntoEmision::query()->sole()->secuencia_actual);
    }

    public function test_does_not_register_when_payments_do_not_add_up(): void
    {
        [, $contribuyente, $predio] = $this->escenario();

        Livewire::test(RecaudacionPredial::class)
            ->call('seleccionarContribuyente', $contribuyente->id)
            ->call('seleccionarPredio', $predio->id)
            ->call('agregarPeriodo', (int) now()->year)
            ->call('registrarCobro', [['forma_pago' => 'EFECTIVO', 'valor' => '0.01', 'numero_documento' => null, 'banco' => null]])
            ->assertSet('ultimoCobro', null);

        $this->assertSame(0, Comprobante::query()->count());
        $this->assertSame(0, PuntoEmision::query()->sole()->secuencia_actual);
    }

    /**
     * @return array{0: User, 1: Contribuyente, 2: Predio}
     */
    private function escenario(): array
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $punto = PuntoEmision::query()->create(['establecimiento_codigo' => '001', 'punto_codigo' => '001', 'secuencia_actual' => 0]);
        $usuario = User::query()->create([
            'perfil_id' => Perfil::query()->create(['nombre' => 'RECAUDADOR'])->id,
            'nombres' => 'Recaudador',
            'correo' => 'recaudador@example.test',
            'password_hash' => 'Password1!',
            'punto_emision_id' => $punto->id,
            'estado' => 'ACTIVO',
        ]);
        $contribuyente = Contribuyente::query()->create([
            'pais_origen' => 'Ecuador', 'tipo_contribuyente' => 'NATURAL', 'tipo_identificacion' => 'CEDULA',
            'identificacion' => '1300000001', 'razon_social' => 'Contribuyente Predial', 'telefono' => '0999999999', 'estado' => 'ACTIVO',
        ]);
        $predio = Predio::query()->create([
            'contribuyente_id' => $contribuyente->id,
            'codigo_catastral' => '13-01-001',
            'fecha_inicio_contribucion' => now()->subYear()->startOfYear()->toDateString(),
            'zona' => 'URBANA',
            'ubicacion' => 'Centro',
            'avaluo_actual' => '25000.00',
            'estado' => 'ACTIVO',
        ]);

        $this->actingAs($usuario);

        return [$usuario, $contribuyente, $predio];
    }

    /**
     * @param  list<int>  $anios
     */
    private function totalCalculado(Predio $predio, array $anios): string
    {
        return app(LiquidacionPredialService::class)->calcular($predio, $anios)['sumas']['total'];
    }
}
