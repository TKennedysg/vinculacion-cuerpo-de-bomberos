<?php

namespace App\Filament\Pages;

use App\Models\Contribuyente;
use App\Models\Predio;
use App\Models\User;
use App\Services\EstadoCuentaPredialService;
use App\Services\LiquidacionPredialService;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

/**
 * TODO(Leo): connect the calculated total and rows to FormaPago and RegistroCobroService.
 * Reserve the treasury sequence only when the final cobro transaction is registered.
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
}
