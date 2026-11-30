<?php

namespace App\Filament\Resources\Predios;

use App\Filament\Resources\Predios\Pages\CreatePredio;
use App\Filament\Resources\Predios\Pages\EditPredio;
use App\Filament\Resources\Predios\Pages\ListPredios;
use App\Filament\Resources\Predios\Schemas\PredioForm;
use App\Filament\Resources\Predios\Tables\PrediosTable;
use App\Models\Predio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PredioResource extends Resource
{
    protected static ?string $model = Predio::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Contribuyentes';

    protected static ?string $navigationLabel = 'Predios';

    protected static ?string $modelLabel = 'predio';

    protected static ?string $pluralModelLabel = 'predios';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    public static function form(Schema $schema): Schema
    {
        return PredioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PrediosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPredios::route('/'),
            'create' => CreatePredio::route('/create'),
            'edit' => EditPredio::route('/{record}/edit'),
        ];
    }
}
