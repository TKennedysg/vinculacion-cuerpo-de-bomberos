<?php

namespace App\Filament\Resources\PermisosFuncionamiento;

use App\Filament\Resources\PermisosFuncionamiento\Pages\CreatePermisoFuncionamiento;
use App\Filament\Resources\PermisosFuncionamiento\Pages\ListPermisosFuncionamiento;
use App\Filament\Resources\PermisosFuncionamiento\Schemas\PermisoFuncionamientoForm;
use App\Filament\Resources\PermisosFuncionamiento\Tables\PermisosFuncionamientoTable;
use App\Models\PermisoFuncionamiento;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Módulo 5 · Santiago. RF-30 a RF-33: permisos de funcionamiento.
 */
class PermisoFuncionamientoResource extends Resource
{
    protected static ?string $model = PermisoFuncionamiento::class;

    protected static ?string $slug = 'permisos-funcionamiento';

    protected static string|\UnitEnum|null $navigationGroup = 'Recaudaciones';

    protected static ?string $navigationLabel = 'Permisos de funcionamiento';

    protected static ?string $modelLabel = 'permiso de funcionamiento';

    protected static ?string $pluralModelLabel = 'permisos de funcionamiento';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function form(Schema $schema): Schema
    {
        return PermisoFuncionamientoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PermisosFuncionamientoTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'establecimiento',
            'comprobante.puntoEmision',
            'comprobante.contribuyente',
            'comprobante.usuario',
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPermisosFuncionamiento::route('/'),
            'create' => CreatePermisoFuncionamiento::route('/emitir'),
        ];
    }
}
