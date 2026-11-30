<?php

namespace App\Filament\Resources\Contribuyentes;

use App\Filament\Resources\Contribuyentes\Pages\CreateContribuyente;
use App\Filament\Resources\Contribuyentes\Pages\EditContribuyente;
use App\Filament\Resources\Contribuyentes\Pages\ListContribuyentes;
use App\Filament\Resources\Contribuyentes\RelationManagers\EstablecimientosRelationManager;
use App\Filament\Resources\Contribuyentes\RelationManagers\PrediosRelationManager;
use App\Filament\Resources\Contribuyentes\Schemas\ContribuyenteForm;
use App\Filament\Resources\Contribuyentes\Tables\ContribuyentesTable;
use App\Models\Contribuyente;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ContribuyenteResource extends Resource
{
    protected static ?string $model = Contribuyente::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Contribuyentes';

    protected static ?string $navigationLabel = 'Contribuyentes';

    protected static ?string $modelLabel = 'contribuyente';

    protected static ?string $pluralModelLabel = 'contribuyentes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function form(Schema $schema): Schema
    {
        return ContribuyenteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContribuyentesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            EstablecimientosRelationManager::class,
            PrediosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContribuyentes::route('/'),
            'create' => CreateContribuyente::route('/create'),
            'edit' => EditContribuyente::route('/{record}/edit'),
        ];
    }
}
