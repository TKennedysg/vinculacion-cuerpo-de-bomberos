<?php

namespace App\Filament\Resources\Contribuyentes\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContribuyentesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('identificacion')
                    ->label('Identificación')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('razon_social')
                    ->label('Razón social / nombres')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('tipo_identificacion')
                    ->label('Tipo')
                    ->badge(),
                TextColumn::make('telefono')
                    ->label('Teléfono'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ACTIVO' ? 'success' : 'gray'),
                TextColumn::make('predios_count')
                    ->label('Predios')
                    ->counts('predios')
                    ->sortable(),
                TextColumn::make('establecimientos_count')
                    ->label('Establecimientos')
                    ->counts('establecimientos')
                    ->sortable(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([])
            ->defaultSort('id', 'desc');
    }
}
