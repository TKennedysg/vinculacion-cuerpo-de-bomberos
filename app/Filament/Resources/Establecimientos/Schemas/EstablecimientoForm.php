<?php

namespace App\Filament\Resources\Establecimientos\Schemas;

use App\Models\Contribuyente;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class EstablecimientoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('contribuyente_id')
                    ->label('Contribuyente')
                    ->relationship('contribuyente', 'razon_social')
                    ->getOptionLabelFromRecordUsing(
                        fn (Contribuyente $record): string => "{$record->razon_social} ({$record->identificacion})",
                    )
                    ->searchable(['razon_social', 'identificacion'])
                    ->preload()
                    ->required(),
                Select::make('tipo')
                    ->label('Tipo de establecimiento')
                    ->options([
                        'FIJO' => 'Establecimiento fijo',
                        'MOVIL' => 'Establecimiento móvil',
                        'OTRO' => 'Otro',
                    ])
                    ->native(false)
                    ->required(),
                TextInput::make('nombre')
                    ->label('Nombre / descripción')
                    ->required()
                    ->maxLength(255),
                Textarea::make('direccion')
                    ->label('Dirección')
                    ->rows(2),
                TextInput::make('telefono')
                    ->label('Teléfono')
                    ->maxLength(30),
                Textarea::make('observaciones')
                    ->label('Observaciones')
                    ->rows(3),
                Select::make('estado')
                    ->label('Estado')
                    ->options([
                        'ACTIVO' => 'Activo',
                        'INACTIVO' => 'Inactivo',
                    ])
                    ->native(false)
                    ->required()
                    ->default('ACTIVO'),
            ])
            ->columns(2);
    }
}
