<?php

namespace App\Filament\Resources\Contribuyentes\Pages;

use App\Filament\Resources\Contribuyentes\ContribuyenteResource;
use App\Models\Contribuyente;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditContribuyente extends EditRecord
{
    protected static string $resource = ContribuyenteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('imprimir')
                ->label('Imprimir ficha')
                ->icon('heroicon-o-printer')
                ->url(fn (Contribuyente $record): string => route('contribuyentes.ficha', [
                    'contribuyente' => $record,
                ]))
                ->openUrlInNewTab(),
        ];
    }
}
