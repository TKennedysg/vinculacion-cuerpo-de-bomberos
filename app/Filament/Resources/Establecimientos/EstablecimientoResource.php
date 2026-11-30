<?php

namespace App\Filament\Resources\Establecimientos;

use App\Filament\Resources\Establecimientos\Pages\CreateEstablecimiento;
use App\Filament\Resources\Establecimientos\Pages\EditEstablecimiento;
use App\Filament\Resources\Establecimientos\Pages\ListEstablecimientos;
use App\Filament\Resources\Establecimientos\Schemas\EstablecimientoForm;
use App\Filament\Resources\Establecimientos\Tables\EstablecimientosTable;
use App\Models\Establecimiento;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EstablecimientoResource extends Resource
{
    protected static ?string $model = Establecimiento::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Contribuyentes';

    protected static ?string $navigationLabel = 'Establecimientos';

    protected static ?string $modelLabel = 'establecimiento';

    protected static ?string $pluralModelLabel = 'establecimientos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function form(Schema $schema): Schema
    {
        return EstablecimientoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EstablecimientosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEstablecimientos::route('/'),
            'create' => CreateEstablecimiento::route('/create'),
            'edit' => EditEstablecimiento::route('/{record}/edit'),
        ];
    }
}
