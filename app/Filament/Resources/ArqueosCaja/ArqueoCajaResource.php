<?php

namespace App\Filament\Resources\ArqueosCaja;

use App\Filament\Resources\ArqueosCaja\Pages\CreateArqueoCaja;
use App\Filament\Resources\ArqueosCaja\Pages\ListArqueosCaja;
use App\Filament\Resources\ArqueosCaja\Schemas\ArqueoCajaForm;
use App\Filament\Resources\ArqueosCaja\Tables\ArqueosCajaTable;
use App\Models\ArqueoCaja;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Módulo 5 · Santiago. RF-39: arqueo físico de efectivo por denominación.
 */
class ArqueoCajaResource extends Resource
{
    protected static ?string $model = ArqueoCaja::class;

    protected static ?string $slug = 'arqueos-caja';

    protected static string|\UnitEnum|null $navigationGroup = 'Recaudaciones';

    protected static ?string $navigationLabel = 'Arqueo de caja';

    protected static ?string $modelLabel = 'arqueo de caja';

    protected static ?string $pluralModelLabel = 'arqueos de caja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 60;

    public static function form(Schema $schema): Schema
    {
        return ArqueoCajaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ArqueosCajaTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['usuario', 'detalles']);
        $usuario = auth()->user();

        if ($usuario instanceof User && ! $usuario->esAdministrador()) {
            $query->where('usuario_id', $usuario->getKey());
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArqueosCaja::route('/'),
            'create' => CreateArqueoCaja::route('/registrar'),
        ];
    }
}
