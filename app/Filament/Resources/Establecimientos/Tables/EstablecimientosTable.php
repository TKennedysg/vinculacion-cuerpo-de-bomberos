<?php

namespace App\Filament\Resources\Establecimientos\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EstablecimientosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('contribuyente.razon_social')
                    ->label('Contribuyente')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('contribuyente.identificacion')
                    ->label('Identificación')
                    ->searchable(),
                TextColumn::make('nombre')
                    ->label('Nombre / descripción')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge(),
                TextColumn::make('pagos_realizados')
                    ->label('Pagos realizados'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ACTIVO' ? 'success' : 'gray'),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([])
            ->defaultSort('id', 'desc');
    }
}
