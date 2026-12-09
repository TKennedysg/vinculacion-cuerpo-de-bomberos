<?php

namespace App\Filament\Resources\ArqueosCaja\Pages;

use App\Filament\Resources\ArqueosCaja\ArqueoCajaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListArqueosCaja extends ListRecords
{
    protected static string $resource = ArqueoCajaResource::class;

    protected ?string $heading = 'Arqueos de caja';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Registrar arqueo'),
        ];
    }
}
