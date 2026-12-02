<?php

namespace Tests\Feature\Pagos;

use App\Livewire\Pagos\FormaPago;
use Livewire\Livewire;
use Tests\TestCase;

class FormaPagoTest extends TestCase
{
    public function test_dispatches_normalized_payment_data_when_the_amount_is_balanced(): void
    {
        Livewire::test(FormaPago::class)
            ->call('abrir', '10.00')
            ->set('formasPago.0.forma_pago', 'DEPOSITO')
            ->set('formasPago.0.valor', '10.00')
            ->set('formasPago.0.numero_documento', ' DEP-123 ')
            ->set('formasPago.0.banco', ' Banco de prueba ')
            ->call('continuar')
            ->assertDispatched('forma-pago-confirmada', function (string $evento, array $parametros): bool {
                return $parametros['formasPago'] === [[
                    'forma_pago' => 'DEPOSITO',
                    'valor' => '10.00',
                    'numero_documento' => 'DEP-123',
                    'banco' => 'Banco de prueba',
                ]];
            })
            ->assertSet('abierto', false);
    }

    public function test_does_not_dispatch_when_payment_forms_do_not_balance(): void
    {
        Livewire::test(FormaPago::class)
            ->call('abrir', '10.00')
            ->set('formasPago.0.forma_pago', 'EFECTIVO')
            ->set('formasPago.0.valor', '9.99')
            ->call('continuar')
            ->assertNotDispatched('forma-pago-confirmada')
            ->assertHasErrors('formasPago');
    }

    public function test_lists_all_nine_supported_payment_forms(): void
    {
        Livewire::test(FormaPago::class)
            ->call('abrir', '5.00')
            ->assertSee('Efectivo')
            ->assertSee('Depósito')
            ->assertSee('Crédito')
            ->assertSee('Transferencia')
            ->assertSee('Cheque certificado')
            ->assertSee('Permuta')
            ->assertSee('Tarjeta de débito')
            ->assertSee('Tarjeta de crédito')
            ->assertSee('Nota de crédito');
    }
}
