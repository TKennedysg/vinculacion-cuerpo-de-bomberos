<?php

namespace App\Filament\Resources\Predios\Schemas;

use App\Models\Contribuyente;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PredioForm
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
                TextInput::make('codigo_catastral')
                    ->label('Código catastral')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('matricula')
                    ->label('Matrícula')
                    ->maxLength(255),
                DatePicker::make('fecha_escritura')
                    ->label('Fecha de escritura'),
                DatePicker::make('fecha_inicio_contribucion')
                    ->label('Fecha inicial de contribución'),
                Select::make('zona')
                    ->label('Zona')
                    ->options([
                        'URBANA' => 'Urbana',
                        'RESIDENCIAL' => 'Residencial',
                        'RURAL' => 'Rural',
                        'INDUSTRIAL' => 'Industrial',
                    ])
                    ->native(false)
                    ->required(),
                Textarea::make('ubicacion')
                    ->label('Ubicación')
                    ->required()
                    ->rows(2)
                    ->columnSpanFull(),
                TextInput::make('area_m2')
                    ->label('Área total (m²)')
                    ->numeric()
                    ->minValue(0),
                TextInput::make('avaluo_actual')
                    ->label('Avalúo actual')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->default(0),
                Textarea::make('observaciones')
                    ->label('Observaciones')
                    ->rows(3),
                Select::make('estado')
                    ->label('Estado')
                    ->options([
                        'ACTIVO' => 'Activo',
                        'INACTIVO' => 'Inactivo',
                        'ANULADO' => 'Anulado',
                        'TRANSFERIDO' => 'Transferido',
                    ])
                    ->native(false)
                    ->required()
                    ->default('ACTIVO'),
            ])
            ->columns(2);
    }
}
