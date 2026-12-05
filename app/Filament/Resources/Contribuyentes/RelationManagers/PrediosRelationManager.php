<?php

namespace App\Filament\Resources\Contribuyentes\RelationManagers;

use App\Filament\Resources\Predios\Schemas\PredioForm;
use App\Filament\Resources\Predios\Tables\PrediosTable;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class PrediosRelationManager extends RelationManager
{
    protected static string $relationship = 'predios';

    protected static ?string $title = 'Predios';

    public function form(Schema $schema): Schema
    {
        return PredioForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return PrediosTable::configure($table)
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
