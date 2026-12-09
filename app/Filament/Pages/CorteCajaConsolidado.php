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
 * Módulo 5 · Santiago. RF-41: corte de caja consolidado de tesorería (solo administrador).
 */
class CorteCajaConsolidado extends Page
{
    protected static ?string $title = 'Corte consolidado de tesorería';

    protected static ?string $navigationLabel = 'Corte consolidado';

    protected static string|UnitEnum|null $navigationGroup = 'Recaudaciones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $slug = 'corte-caja-consolidado';

    protected static ?int $navigationSort = 80;

    protected string $view = 'filament.pages.corte-caja-consolidado';

    public string $desde = '';

    public string $hasta = '';

    public static function canAccess(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof User
            && $usuario->estado === 'ACTIVO'
            && $usuario->esAdministrador();
    }

    public function mount(): void
    {
        $this->desde = now()->toDateString();
        $this->hasta = now()->toDateString();
    }

    public function descargarPdf(): ?StreamedResponse
    {
        $consolidado = $this->consolidado();

        if ($consolidado['error'] !== null) {
            return null;
        }

        $contenido = Pdf::loadView('pdf.corte-caja-consolidado', ['consolidado' => $consolidado])->output();

        return response()->streamDownload(
            function () use ($contenido): void {
                echo $contenido;
            },
            "corte-consolidado-{$this->desde}-a-{$this->hasta}.pdf",
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['consolidado' => $this->consolidado()];
    }

    /**
     * @return array<string, mixed>
     */
    private function consolidado(): array
    {
        try {
            return [...app(CorteCajaService::class)->consolidado($this->desde, $this->hasta), 'error' => null];
        } catch (DomainException $excepcion) {
            return ['error' => $excepcion->getMessage()];
        }
    }
}
