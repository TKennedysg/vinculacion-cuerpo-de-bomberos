<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\CorteCajaService;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Módulo 5 · Santiago. RF-40: corte de caja diario por recaudador.
 * El recaudador solo ve su propio corte; el administrador puede elegir cualquier recaudador.
 */
class CorteCajaDiario extends Page
{
    protected static ?string $title = 'Corte de caja diario';

    protected static ?string $navigationLabel = 'Corte de caja diario';

    protected static string|UnitEnum|null $navigationGroup = 'Recaudaciones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $slug = 'corte-caja-diario';

    protected static ?int $navigationSort = 70;

    protected string $view = 'filament.pages.corte-caja-diario';

    public string $fecha = '';

    public ?int $usuarioId = null;

    public static function canAccess(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof User
            && $usuario->estado === 'ACTIVO'
            && ($usuario->esAdministrador() || $usuario->esRecaudador());
    }

    public function mount(): void
    {
        $this->fecha = now()->toDateString();
        $this->usuarioId = (int) auth()->id();
    }

    public function descargarPdf(): ?StreamedResponse
    {
        $corte = $this->corte();

        if ($corte['error'] !== null) {
            return null;
        }

        $contenido = Pdf::loadView('pdf.corte-caja-diario', ['corte' => $corte])->output();

        return response()->streamDownload(
            function () use ($contenido): void {
                echo $contenido;
            },
            "corte-caja-{$this->fecha}.pdf",
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'corte' => $this->corte(),
            'esAdministrador' => $this->usuarioActual()->esAdministrador(),
            'recaudadores' => $this->usuarioActual()->esAdministrador()
                ? User::query()
                    ->whereHas('perfil', fn ($query) => $query->whereIn('nombre', ['RECAUDADOR', 'ADMINISTRADOR']))
                    ->orderBy('nombres')
                    ->pluck('nombres', 'id')
                    ->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function corte(): array
    {
        try {
            return [...app(CorteCajaService::class)->porRecaudador($this->recaudadorSeleccionado(), $this->fecha), 'error' => null];
        } catch (DomainException $excepcion) {
            return ['error' => $excepcion->getMessage()];
        }
    }

    private function recaudadorSeleccionado(): User
    {
        $actual = $this->usuarioActual();

        if (! $actual->esAdministrador()) {
            return $actual;
        }

        return User::query()->find($this->usuarioId) ?? $actual;
    }

    private function usuarioActual(): User
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        return $usuario;
    }
}
