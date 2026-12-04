<?php

namespace App\Filament\Resources\PermisosFuncionamiento\Pages;

use App\Filament\Resources\PermisosFuncionamiento\PermisoFuncionamientoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPermisosFuncionamiento extends ListRecords
{
    protected static string $resource = PermisoFuncionamientoResource::class;

    protected ?string $heading = 'Historial de permisos de funcionamiento';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Emitir permiso'),
        ];
    }
}
