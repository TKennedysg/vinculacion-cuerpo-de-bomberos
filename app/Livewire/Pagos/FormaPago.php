<?php

namespace App\Livewire\Pagos;

use App\Services\RegistroCobroService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class FormaPago extends Component
{
    public string $valorACancelar = '0.00';

    public bool $abierto = false;

    /** @var list<array{forma_pago: string, valor: string, numero_documento: string, banco: string}> */
    public array $formasPago = [];

    public function mount(string $valorACancelar = '0.00'): void
    {
        $this->valorACancelar = $valorACancelar;
    }

    #[On('abrir-forma-pago')]
    public function abrir(string $valorACancelar): void
    {
        $this->valorACancelar = $valorACancelar;
        $this->formasPago = [$this->formaPagoVacia()];
        $this->resetValidation();
        $this->abierto = true;
    }

    /**
     * @return array<string, string>
     */
    public function opcionesFormaPago(): array
    {
        return RegistroCobroService::opcionesFormaPago();
    }

    public function agregarFormaPago(): void
    {
        $this->formasPago[] = $this->formaPagoVacia();
    }

    public function eliminarFormaPago(int $indice): void
    {
        if (! array_key_exists($indice, $this->formasPago)) {
            return;
        }

        unset($this->formasPago[$indice]);
        $this->formasPago = array_values($this->formasPago);
    }

    public function sumaFormaPagoEnCentavos(): int
    {
        $suma = 0;

        foreach ($this->formasPago as $formaPago) {
            if (! is_array($formaPago)) {
                continue;
            }

            $suma += $this->montoEnCentavos($formaPago['valor'] ?? null);
        }

        return $suma;
    }

    public function diferenciaEnCentavos(): int
    {
        return $this->montoEnCentavos($this->valorACancelar) - $this->sumaFormaPagoEnCentavos();
    }

    public function estaCuadrado(): bool
    {
        if ($this->montoEnCentavos($this->valorACancelar) <= 0 || $this->formasPago === []) {
            return false;
        }

        foreach ($this->formasPago as $formaPago) {
            if (! is_array($formaPago)) {
                return false;
            }

            if (! in_array($formaPago['forma_pago'] ?? '', array_keys(RegistroCobroService::opcionesFormaPago()), true)) {
                return false;
            }

            if ($this->montoEnCentavos($formaPago['valor'] ?? null) <= 0) {
                return false;
            }
        }

        return $this->diferenciaEnCentavos() === 0;
    }

    public function formatearCentavos(int $centavos): string
    {
        $signo = $centavos < 0 ? '-$' : '$';
        $valorAbsoluto = abs($centavos);
        $unidades = intdiv($valorAbsoluto, 100);
        $fraccion = $valorAbsoluto % 100;

        return $signo.number_format($unidades, 0, ',', '.').','.str_pad((string) $fraccion, 2, '0', STR_PAD_LEFT);
    }

    public function continuar(): void
    {
        $reglas = [
            'valorACancelar' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'formasPago' => ['required', 'array', 'min:1'],
            'formasPago.*.forma_pago' => ['required', 'string', Rule::in(array_keys(RegistroCobroService::opcionesFormaPago()))],
            'formasPago.*.valor' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'formasPago.*.numero_documento' => ['nullable', 'string', 'max:255'],
            'formasPago.*.banco' => ['nullable', 'string', 'max:255'],
        ];

        foreach ($this->formasPago as $indice => $formaPago) {
            if (! is_array($formaPago)) {
                continue;
            }

            $tipoFormaPago = $formaPago['forma_pago'] ?? '';

            if (! is_string($tipoFormaPago)) {
                continue;
            }

            foreach (RegistroCobroService::camposObligatoriosPorFormaPago($tipoFormaPago) as $campo) {
                $reglas["formasPago.{$indice}.{$campo}"] = ['required', 'string', 'max:255'];
            }
        }

        $this->validate($reglas, [
            'valorACancelar.required' => 'El valor a cancelar es obligatorio.',
            'valorACancelar.gt' => 'El valor a cancelar debe ser mayor que cero.',
            'valorACancelar.decimal' => 'El valor a cancelar debe tener máximo dos decimales.',
            'formasPago.required' => 'Agrega al menos una forma de pago.',
            'formasPago.min' => 'Agrega al menos una forma de pago.',
            'formasPago.*.forma_pago.required' => 'Selecciona una forma de pago.',
            'formasPago.*.valor.required' => 'Ingresa el valor de esta forma de pago.',
            'formasPago.*.valor.gt' => 'El valor debe ser mayor que cero.',
            'formasPago.*.valor.decimal' => 'El valor debe tener máximo dos decimales.',
        ]);

        if ($this->diferenciaEnCentavos() !== 0) {
            $this->addError('formasPago', 'La suma de las formas de pago debe coincidir exactamente con el valor a cancelar.');

            return;
        }

        $formasPagoConfirmadas = array_map(fn (array $formaPago): array => [
            'forma_pago' => $formaPago['forma_pago'],
            'valor' => $this->montoNormalizado($formaPago['valor']),
            'numero_documento' => $this->valorOpcional($formaPago['numero_documento'] ?? ''),
            'banco' => $this->valorOpcional($formaPago['banco'] ?? ''),
        ], $this->formasPago);

        $this->dispatch('forma-pago-confirmada', formasPago: $formasPagoConfirmadas);
        $this->cerrar();
    }

    public function cerrar(): void
    {
        $this->abierto = false;
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.pagos.forma-pago');
    }

    /**
     * @return array{forma_pago: string, valor: string, numero_documento: string, banco: string}
     */
    private function formaPagoVacia(): array
    {
        return [
            'forma_pago' => '',
            'valor' => '',
            'numero_documento' => '',
            'banco' => '',
        ];
    }

    public function montoEnCentavos(mixed $monto): int
    {
        if (! is_string($monto) && ! is_int($monto)) {
            return 0;
        }

        $monto = (string) $monto;

        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $monto)) {
            return 0;
        }

        [$unidades, $fraccion] = array_pad(explode('.', $monto, 2), 2, '');

        return ((int) $unidades * 100) + (int) str_pad($fraccion, 2, '0', STR_PAD_RIGHT);
    }

    private function montoNormalizado(string $monto): string
    {
        [$unidades, $fraccion] = array_pad(explode('.', $monto, 2), 2, '');

        return $unidades.'.'.str_pad($fraccion, 2, '0', STR_PAD_RIGHT);
    }

    private function valorOpcional(string $valor): ?string
    {
        $valor = trim($valor);

        return $valor === '' ? null : $valor;
    }
}
