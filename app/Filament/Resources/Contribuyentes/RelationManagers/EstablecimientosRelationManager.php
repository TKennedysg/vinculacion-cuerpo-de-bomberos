<?php

namespace App\Filament\Resources\Contribuyentes\RelationManagers;

use App\Filament\Resources\Establecimientos\Schemas\EstablecimientoForm;
use App\Filament\Resources\Establecimientos\Tables\EstablecimientosTable;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class EstablecimientosRelationManager extends RelationManager
{
    protected static string $relationship = 'establecimientos';

    protected static ?string $title = 'Establecimientos';

    public function form(Schema $schema): Schema
    {
        return EstablecimientoForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return EstablecimientosTable::configure($table)
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
