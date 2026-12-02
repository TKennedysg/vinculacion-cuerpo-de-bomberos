<?php

namespace App\Filament\Resources\Comprobantes;

use App\Filament\Resources\Comprobantes\Pages\ManageComprobantes;
use App\Filament\Resources\Comprobantes\Tables\ComprobantesTable;
use App\Models\Comprobante;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ComprobanteResource extends Resource
{
    protected static ?string $model = Comprobante::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Recaudaciones';

    protected static ?string $navigationLabel = 'Historial de contribuciones';

    protected static ?string $modelLabel = 'comprobante';

    protected static ?string $pluralModelLabel = 'historial de contribuciones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return ComprobantesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'puntoEmision',
            'contribuyente',
            'usuario',
            'liquidaciones.predio',
            'certificado.predios',
        ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageComprobantes::route('/'),
        ];
    }
}
