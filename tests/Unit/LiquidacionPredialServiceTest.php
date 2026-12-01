<?php

namespace Tests\Unit;

use App\Models\Predio;
use App\Services\LiquidacionPredialService;
use InvalidArgumentException;
use Tests\TestCase;

class LiquidacionPredialServiceTest extends TestCase
{
    public function test_applies_the_annual_minimum_and_administrative_difference(): void
    {
        $predio = $this->crearPredio('5000.00');

        $resultado = (new LiquidacionPredialService())->calcular($predio, [2024]);

        $this->assertSame([
            'predio_id' => 17,
            'anio_fiscal' => 2024,
            'avaluo' => '5000.00',
            'subtotal' => '0.75',
            'porcentaje_descuento' => '0.00',
            'valor_descuento' => '0.00',
            'total_base' => '0.75',
            'intereses' => '0.00',
            'multa' => '0.00',
            'gastos_administrativos' => '0.50',
            'total' => '1.25',
        ], $resultado['filas'][0]);
    }

    public function test_does_not_add_administrative_costs_when_the_subtotal_exceeds_the_minimum(): void
    {
        $predio = $this->crearPredio('10000.00');

        $resultado = (new LiquidacionPredialService())->calcular($predio, [2024]);

        $this->assertSame('1.50', $resultado['filas'][0]['subtotal']);
        $this->assertSame('0.00', $resultado['filas'][0]['gastos_administrativos']);
        $this->assertSame('1.50', $resultado['filas'][0]['total']);
    }

    public function test_rounds_the_annual_contribution_to_two_decimal_places(): void
    {
        $predio = $this->crearPredio('5999.99');

        $resultado = (new LiquidacionPredialService())->calcular($predio, [2024]);

        $this->assertSame('0.90', $resultado['filas'][0]['subtotal']);
        $this->assertSame('0.35', $resultado['filas'][0]['gastos_administrativos']);
        $this->assertSame('1.25', $resultado['sumas']['total']);
    }

    public function test_sums_the_breakdown_for_multiple_periods(): void
    {
        $predio = $this->crearPredio('5000.00');

        $resultado = (new LiquidacionPredialService())->calcular($predio, [2025, 2024]);

        $this->assertSame([2024, 2025], array_column($resultado['filas'], 'anio_fiscal'));
        $this->assertSame('10000.00', $resultado['sumas']['avaluo']);
        $this->assertSame('1.50', $resultado['sumas']['subtotal']);
        $this->assertSame('1.00', $resultado['sumas']['gastos_administrativos']);
        $this->assertSame('2.50', $resultado['sumas']['total']);
    }

    public function test_rejects_an_empty_period_list(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new LiquidacionPredialService())->calcular($this->crearPredio('5000.00'), []);
    }

    public function test_rejects_duplicate_periods(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new LiquidacionPredialService())->calcular($this->crearPredio('5000.00'), [2024, 2024]);
    }

    public function test_rejects_periods_before_the_predio_contribution_start_date(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new LiquidacionPredialService())->calcular($this->crearPredio('5000.00'), [2019]);
    }

    public function test_rejects_a_negative_appraisal(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new LiquidacionPredialService())->calcular($this->crearPredio('-1.00'), [2024]);
    }

    public function test_rejects_future_periods(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new LiquidacionPredialService())->calcular($this->crearPredio('5000.00'), [now()->year + 1]);
    }

    public function test_requires_a_contribution_start_date(): void
    {
        $predio = $this->crearPredio('5000.00');
        $predio->setAttribute('fecha_inicio_contribucion', null);

        $this->expectException(InvalidArgumentException::class);

        (new LiquidacionPredialService())->calcular($predio, [2024]);
    }

    private function crearPredio(string $avaluo): Predio
    {
        $predio = new Predio;
        $predio->setAttribute('id', 17);
        $predio->setAttribute('avaluo_actual', $avaluo);
        $predio->setAttribute('fecha_inicio_contribucion', '2020-01-01');

        return $predio;
    }
}
