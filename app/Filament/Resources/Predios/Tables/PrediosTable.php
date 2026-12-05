<?php

namespace App\Filament\Resources\Predios\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PrediosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('codigo_catastral')
                    ->label('Código catastral')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('matricula')
                    ->label('Matrícula')
                    ->searchable(),
                TextColumn::make('contribuyente.razon_social')
                    ->label('Contribuyente')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('zona')
                    ->label('Zona')
                    ->badge(),
                TextColumn::make('avaluo_actual')
                    ->label('Avalúo')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('pagos_realizados')
                    ->label('Pagos realizados'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACTIVO' => 'success',
                        'ANULADO' => 'danger',
                        'TRANSFERIDO' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([])
            ->defaultSort('id', 'desc');
    }
}
