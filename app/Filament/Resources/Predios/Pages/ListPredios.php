<?php

namespace App\Filament\Resources\Predios\Pages;

use App\Filament\Resources\Predios\PredioResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPredios extends ListRecords
{
    protected static string $resource = PredioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
