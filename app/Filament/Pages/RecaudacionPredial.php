<?php

namespace App\Filament\Pages;

use App\Livewire\Pagos\FormaPago;
use App\Models\Comprobante;
use App\Models\Contribuyente;
use App\Models\LiquidacionDetalle;
use App\Models\Predio;
use App\Models\PuntoEmision;
use App\Models\User;
use App\Services\EstadoCuentaPredialService;
use App\Services\LiquidacionPredialService;
use App\Services\RegistroCobroService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\WithPagination;

/**
 * Módulo 3 · RF-13 a RF-21: recaudación de la contribución predial.
 * El cobro se registra con el modal FormaPago y RegistroCobroService del Módulo 4 (RF-22 a RF-24):
 * la secuencia de tesorería se reserva solo al confirmar el cobro, dentro de la misma transacción.
 */
class RecaudacionPredial extends Page
{
    use WithPagination;

    protected static ?string $title = 'Recaudación predial';

    protected static ?string $navigationLabel = 'Recaudación predial';

    protected static string|\UnitEnum|null $navigationGroup = 'Recaudaciones';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $slug = 'recaudacion-predial';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.recaudacion-predial';

    public string $busqueda = '';

    #[Locked]
    public ?int $contribuyenteSeleccionadoId = null;

    #[Locked]
    public ?int $predioSeleccionadoId = null;

    #[Locked]
    public array $aniosSeleccionados = [];

    public string $observacion = 'SIN NOVEDAD';

    public bool $mostrarModalPredios = false;

    /** @var array{id: int, numero: string, total: string}|null */
    #[Locked]
    public ?array $ultimoCobro = null;

    private EstadoCuentaPredialService $estadoCuentaPredialService;

    private LiquidacionPredialService $liquidacionPredialService;

    public function boot(
        EstadoCuentaPredialService $estadoCuentaPredialService,
        LiquidacionPredialService $liquidacionPredialService,
    ): void {
        $this->estadoCuentaPredialService = $estadoCuentaPredialService;
        $this->liquidacionPredialService = $liquidacionPredialService;
    }

    public static function canAccess(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof User
            && $usuario->estado === 'ACTIVO'
            && ($usuario->esAdministrador() || $usuario->esRecaudador());
    }

    public function updatedBusqueda(): void
    {
        $this->resetPage();
    }

    public function seleccionarContribuyente(int $contribuyenteId): void
    {
        $contribuyente = Contribuyente::query()
            ->where('estado', 'ACTIVO')
            ->findOrFail($contribuyenteId);

        $this->contribuyenteSeleccionadoId = (int) $contribuyente->getKey();
        $this->predioSeleccionadoId = null;
        $this->aniosSeleccionados = [];
        $this->mostrarModalPredios = true;
    }

    public function cerrarModalPredios(): void
    {
        $this->mostrarModalPredios = false;
    }

    public function seleccionarPredio(int $predioId): void
    {
        $contribuyente = $this->obtenerContribuyenteSeleccionado();

        $predio = $contribuyente->predios()
            ->where('estado', 'ACTIVO')
            ->findOrFail($predioId);

        $this->predioSeleccionadoId = (int) $predio->getKey();
        $this->aniosSeleccionados = [];
        $this->mostrarModalPredios = false;
    }

    public function agregarPeriodo(int|string $anioFiscal): void
    {
        $anio = filter_var($anioFiscal, FILTER_VALIDATE_INT);

        if ($anio === false) {
            throw ValidationException::withMessages([
                'aniosSeleccionados' => 'El periodo fiscal seleccionado no es válido.',
            ]);
        }

        $predio = $this->obtenerPredioSeleccionado();
        $aniosAdeudados = $this->estadoCuentaPredialService->aniosAdeudadosParaPredio($predio);

        if (! in_array($anio, $aniosAdeudados, true)) {
            throw ValidationException::withMessages([
                'aniosSeleccionados' => 'El periodo ya está pagado o no corresponde a este predio.',
            ]);
        }

        if (in_array($anio, $this->aniosSeleccionados, true)) {
            return;
        }

        $this->aniosSeleccionados[] = $anio;
        sort($this->aniosSeleccionados, SORT_NUMERIC);
    }

    public function quitarPeriodo(int|string $anioFiscal): void
    {
        $anio = filter_var($anioFiscal, FILTER_VALIDATE_INT);

        if ($anio === false) {
            return;
        }

        $this->aniosSeleccionados = array_values(array_filter(
            $this->aniosSeleccionados,
            fn (int $anioSeleccionado): bool => $anioSeleccionado !== $anio,
        ));
    }

    /**
     * Abre el modal de formas de pago con el total calculado en el servidor.
     */
    public function cobrar(): void
    {
        try {
            $predio = $this->obtenerPredioSeleccionado();
            $this->validarPuntoEmision();
            $calculo = $this->calcularSeleccion($predio);
        } catch (ValidationException $excepcion) {
            Notification::make()
                ->warning()
                ->title('No se puede cobrar todavía')
                ->body(collect($excepcion->errors())->flatten()->first())
                ->send();

            return;
        }

        $this->ultimoCobro = null;
        $this->dispatch('abrir-forma-pago', valorACancelar: $calculo['sumas']['total'])->to(FormaPago::class);
    }

    /**
     * RF-24: registra el cobro cuando el modal confirma que las formas de pago cuadran.
     *
     * @param  list<array{forma_pago: string, valor: string, numero_documento: ?string, banco: ?string}>  $formasPago
     */
    #[On('forma-pago-confirmada')]
    public function registrarCobro(array $formasPago): void
    {
        try {
            $predio = $this->obtenerPredioSeleccionado();
            $puntoEmision = $this->validarPuntoEmision();
            $calculo = $this->calcularSeleccion($predio);
            $anios = $this->aniosSeleccionados;

            $comprobante = app(RegistroCobroService::class)->registrar(
                $puntoEmision,
                [
                    'tipo' => 'PREDIAL',
                    'fecha_emision' => now()->toDateString(),
                    'contribuyente_id' => (int) $predio->contribuyente_id,
                    'usuario_id' => (int) auth()->id(),
                    'valor_total' => $calculo['sumas']['total'],
                    'observacion' => filled(trim($this->observacion)) ? trim($this->observacion) : 'SIN NOVEDAD',
                ],
                $formasPago,
                function (Comprobante $comprobante) use ($predio, $calculo, $anios): void {
                    // Revalida dentro de la transacción: otro recaudador pudo cobrar el mismo año.
                    $pendientes = $this->estadoCuentaPredialService->aniosAdeudadosParaPredio($predio);

                    if (array_diff($anios, $pendientes) !== []) {
                        throw ValidationException::withMessages([
                            'aniosSeleccionados' => 'Uno de los periodos acaba de ser cobrado por otro usuario. Actualice la liquidación.',
                        ]);
                    }

                    $campos = (new LiquidacionDetalle)->getFillable();

                    foreach ($calculo['filas'] as $fila) {
                        $comprobante->liquidaciones()->create(array_intersect_key($fila, array_flip($campos)));
                    }
                },
            );
        } catch (ValidationException $excepcion) {
            Notification::make()
                ->danger()
                ->title('No se pudo registrar el cobro')
                ->body(collect($excepcion->errors())->flatten()->first())
                ->persistent()
                ->send();

            return;
        }

        $punto = $comprobante->puntoEmision;
        $numero = "{$punto->establecimiento_codigo}-{$punto->punto_codigo}-{$comprobante->secuencial}";

        $this->ultimoCobro = [
            'id' => (int) $comprobante->getKey(),
            'numero' => $numero,
            'total' => (string) $comprobante->valor_total,
        ];
        $this->aniosSeleccionados = [];
        $this->observacion = 'SIN NOVEDAD';

        Notification::make()
            ->success()
            ->title("Cobro registrado: comprobante {$numero}")
            ->send();
    }

    public function getViewData(): array
    {
        $contribuyentes = $this->buscarContribuyentes()->paginate(10);
        $contribuyente = $this->obtenerContribuyenteSeleccionadoSiExiste();
        $predios = $contribuyente?->predios()
            ->where('estado', 'ACTIVO')
            ->orderBy('codigo_catastral')
            ->get(['id', 'codigo_catastral', 'matricula', 'fecha_escritura', 'fecha_inicio_contribucion', 'area_m2', 'avaluo_actual', 'ubicacion']);
        $predio = $contribuyente?->predios()
            ->where('estado', 'ACTIVO')
            ->find($this->predioSeleccionadoId);
        $aniosDisponibles = $predio === null
            ? []
            : $this->estadoCuentaPredialService->aniosAdeudadosParaPredio($predio);

        $this->aniosSeleccionados = array_values(array_intersect(
            $this->aniosSeleccionados,
            $aniosDisponibles,
        ));

        $calculo = $predio === null || $this->aniosSeleccionados === []
            ? null
            : $this->liquidacionPredialService->calcular($predio, $this->aniosSeleccionados);

        return [
            'contribuyentes' => $contribuyentes,
            'contribuyenteSeleccionado' => $contribuyente,
            'predios' => $predios ?? collect(),
            'predioSeleccionado' => $predio,
            'aniosDisponibles' => $aniosDisponibles,
            'calculo' => $calculo,
            'edadContribuyente' => $contribuyente?->fecha_nacimiento?->age,
            'puntoEmision' => auth()->user()?->puntoEmision,
            'numeroSiguiente' => $this->numeroSiguiente(),
            'fechaEmision' => now(),
        ];
    }

    private function buscarContribuyentes(): Builder
    {
        $termino = mb_substr(trim($this->busqueda), 0, 100);

        return Contribuyente::query()
            ->where('estado', 'ACTIVO')
            ->when($termino !== '', function (Builder $query) use ($termino): void {
                $query->where(function (Builder $consulta) use ($termino): void {
                    $consulta
                        ->where('razon_social', 'like', '%'.$termino.'%')
                        ->orWhere('identificacion', 'like', '%'.$termino.'%');

                    if (ctype_digit($termino)) {
                        $consulta->orWhere('id', (int) $termino);
                    }
                });
            })
            ->orderBy('razon_social')
            ->orderBy('id');
    }

    private function obtenerContribuyenteSeleccionado(): Contribuyente
    {
        return $this->obtenerContribuyenteSeleccionadoSiExiste()
            ?? throw ValidationException::withMessages([
                'contribuyenteSeleccionadoId' => 'Seleccione un contribuyente activo.',
            ]);
    }

    private function obtenerContribuyenteSeleccionadoSiExiste(): ?Contribuyente
    {
        if ($this->contribuyenteSeleccionadoId === null) {
            return null;
        }

        return Contribuyente::query()
            ->where('estado', 'ACTIVO')
            ->find($this->contribuyenteSeleccionadoId);
    }

    private function obtenerPredioSeleccionado(): Predio
    {
        $contribuyente = $this->obtenerContribuyenteSeleccionado();

        if ($this->predioSeleccionadoId === null) {
            throw ValidationException::withMessages([
                'predioSeleccionadoId' => 'Seleccione un predio activo.',
            ]);
        }

        return $contribuyente->predios()
            ->where('estado', 'ACTIVO')
            ->findOrFail($this->predioSeleccionadoId);
    }

    /**
     * RF-18: número que tendrá el comprobante. Es referencial; el definitivo se reserva al confirmar el cobro.
     */
    private function numeroSiguiente(): ?string
    {
        $punto = auth()->user()?->puntoEmision;

        if ($punto === null) {
            return null;
        }

        return sprintf(
            '%s-%s-%s',
            str_pad($punto->establecimiento_codigo, 3, '0', STR_PAD_LEFT),
            str_pad($punto->punto_codigo, 3, '0', STR_PAD_LEFT),
            str_pad((string) ($punto->secuencia_actual + 1), 9, '0', STR_PAD_LEFT),
        );
    }

    private function validarPuntoEmision(): PuntoEmision
    {
        $punto = auth()->user()?->puntoEmision;

        if ($punto === null) {
            throw ValidationException::withMessages([
                'puntoEmision' => 'Su usuario no tiene un punto de emisión asignado. Pida al administrador que le asigne uno.',
            ]);
        }

        return $punto;
    }

    /**
     * @return array{filas: array<int, array<string, mixed>>, sumas: array<string, string>}
     */
    private function calcularSeleccion(Predio $predio): array
    {
        $pendientes = $this->estadoCuentaPredialService->aniosAdeudadosParaPredio($predio);
        $anios = array_values(array_intersect($this->aniosSeleccionados, $pendientes));

        if ($anios === [] || count($anios) !== count($this->aniosSeleccionados)) {
            throw ValidationException::withMessages([
                'aniosSeleccionados' => 'Agregue al menos un periodo adeudado antes de cobrar.',
            ]);
        }

        return $this->liquidacionPredialService->calcular($predio, $anios);
    }
}
