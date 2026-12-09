<?php

namespace App\Filament\Resources\Contribuyentes\Schemas;

use App\Models\Contribuyente;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ContribuyenteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('pais_origen')
                    ->label('País de origen')
                    ->options([
                        'ECUADOR' => 'Ecuador',
                        'COLOMBIA' => 'Colombia',
                        'PERU' => 'Perú',
                        'OTRO' => 'Otro',
                    ])
                    ->searchable()
                    ->required(),
                Select::make('tipo_contribuyente')
                    ->label('Tipo de contribuyente')
                    ->options([
                        'NATURAL' => 'Persona natural',
                        'JURIDICA' => 'Persona jurídica',
                        'PROPIETARIO' => 'Propietario',
                    ])
                    ->native(false)
                    ->required(),
                Select::make('tipo_identificacion')
                    ->label('Tipo de identificación')
                    ->options([
                        'CEDULA' => 'Cédula',
                        'RUC' => 'RUC',
                        'PASAPORTE' => 'Pasaporte',
                    ])
                    ->native(false)
                    ->required(),
                TextInput::make('identificacion')
                    ->label('Identificación')
                    ->required()
                    ->maxLength(30)
                    ->unique(ignoreRecord: true),
                TextInput::make('razon_social')
                    ->label('Razón social / nombres completos')
                    ->required()
                    ->maxLength(255),
                TextInput::make('representante_legal')
                    ->label('Representante legal')
                    ->maxLength(255),
                Textarea::make('direccion')
                    ->label('Dirección')
                    ->rows(2)
                    ->columnSpanFull(),
                Select::make('zona')
                    ->label('Zona')
                    ->options([
                        'URBANA' => 'Urbana',
                        'RURAL' => 'Rural',
                    ])
                    ->native(false),
                TextInput::make('correo')
                    ->label('Correo electrónico')
                    ->email()
                    ->maxLength(255),
                TextInput::make('telefono')
                    ->label('Teléfono')
                    ->required()
                    ->maxLength(30),
                TextInput::make('telefono_domicilio')
                    ->label('Teléfono de domicilio')
                    ->maxLength(30),
                TextInput::make('celular')
                    ->label('Celular')
                    ->maxLength(30),
                DatePicker::make('fecha_nacimiento')
                    ->label('Fecha de nacimiento')
                    ->maxDate(now()),
                Select::make('estado')
                    ->label('Estado')
                    ->options([
                        'ACTIVO' => 'Activo',
                        'INACTIVO' => 'Inactivo',
                    ])
                    ->native(false)
                    ->required()
                    ->default('ACTIVO'),
                Placeholder::make('predios_activos')
                    ->label('Predios activos')
                    ->content(fn (?Contribuyente $record): string => (string) ($record?->predios()->where('estado', 'ACTIVO')->count() ?? 0))
                    ->visibleOn('edit'),
                Placeholder::make('predios_inactivos')
                    ->label('Predios inactivos')
                    ->content(fn (?Contribuyente $record): string => (string) ($record?->predios()->where('estado', 'INACTIVO')->count() ?? 0))
                    ->visibleOn('edit'),
                Placeholder::make('predios_anulados')
                    ->label('Predios anulados')
                    ->content(fn (?Contribuyente $record): string => (string) ($record?->predios()->where('estado', 'ANULADO')->count() ?? 0))
                    ->visibleOn('edit'),
                Placeholder::make('predios_transferidos')
                    ->label('Predios transferidos')
                    ->content(fn (?Contribuyente $record): string => (string) ($record?->predios()->where('estado', 'TRANSFERIDO')->count() ?? 0))
                    ->visibleOn('edit'),
                Placeholder::make('predios_total')
                    ->label('Total de predios')
                    ->content(fn (?Contribuyente $record): string => (string) ($record?->predios()->count() ?? 0))
                    ->visibleOn('edit'),
            ])
            ->columns(2);
    }
}
