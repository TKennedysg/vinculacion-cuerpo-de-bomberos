<?php

namespace App\Filament\Resources\PermisosFuncionamiento\Schemas;

use App\Models\Contribuyente;
use App\Models\Establecimiento;
use App\Services\PermisoFuncionamientoService;
use App\Services\RegistroCobroService;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * RF-30 (emisión), RF-31 (búsqueda de contribuyentes con RUC o cédula) y RF-32 (establecimiento del contribuyente).
 */
class PermisoFuncionamientoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contribuyente')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('contribuyente_id')
                            ->label('Contribuyente (RUC o cédula)')
                            ->helperText('Busca por identificación o por nombre / razón social.')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => self::buscarContribuyentes($search))
                            ->getOptionLabelUsing(fn ($value): ?string => self::etiquetaContribuyente(Contribuyente::query()->find($value)))
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('establecimiento_id', null);
                                $set('direccion_local', null);
                            })
                            ->columnSpanFull(),
                        TextEntry::make('representante_legal')
                            ->label('Representante legal')
                            ->state(fn (Get $get): string => Contribuyente::query()->find($get('contribuyente_id'))?->representante_legal ?: '—'),
                        TextEntry::make('telefono_referencia')
                            ->label('Teléfono de referencia')
                            ->state(fn (Get $get): string => Contribuyente::query()->find($get('contribuyente_id'))?->telefono ?: '—'),
                    ]),

                Section::make('Permiso')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('establecimiento_id')
                            ->label('Establecimiento comercial')
                            ->options(fn (Get $get): array => self::establecimientosDe($get('contribuyente_id')))
                            ->disabled(fn (Get $get): bool => blank($get('contribuyente_id')))
                            ->helperText('Solo aparecen los establecimientos activos del contribuyente seleccionado.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $set('direccion_local', Establecimiento::query()->find($state)?->direccion);
                            })
                            ->columnSpanFull(),
                        Textarea::make('direccion_local')
                            ->label('Dirección del local')
                            ->rows(2)
                            ->maxLength(500)
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('concepto')
                            ->label('Concepto')
                            ->default(PermisoFuncionamientoService::CONCEPTO_POR_DEFECTO)
                            ->maxLength(255)
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('anio_desde')
                            ->label('Año desde')
                            ->integer()
                            ->minValue(1990)
                            ->maxValue((int) now()->year + 1)
                            ->default((int) now()->year)
                            ->required(),
                        TextInput::make('anio_hasta')
                            ->label('Año hasta')
                            ->integer()
                            ->minValue(1990)
                            ->maxValue((int) now()->year + 1)
                            ->gte('anio_desde')
                            ->default((int) now()->year)
                            ->required(),
                        TextInput::make('valor')
                            ->label('Valor a cancelar')
                            ->helperText('TODO(regla-pendiente): confirmar con el Cuerpo de Bomberos cómo se calcula la tasa.')
                            ->prefix('$')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->live(onBlur: true)
                            ->required(),
                        Textarea::make('observacion')
                            ->label('Observación')
                            ->default('SIN NOVEDAD')
                            ->rows(2)
                            ->maxLength(500),
                    ]),

                // Formas de pago (RF-22/23): mismas opciones y validación que RegistroCobroService del Módulo 4.
                Section::make('Formas de pago')
                    ->description('La suma de las formas de pago debe ser igual al valor a cancelar (diferencia $0.00).')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('pagos')
                            ->label('')
                            ->schema([
                                Select::make('forma_pago')
                                    ->label('Forma de pago')
                                    ->options(RegistroCobroService::opcionesFormaPago())
                                    ->default('EFECTIVO')
                                    ->native(false)
                                    ->required(),
                                TextInput::make('valor')
                                    ->label('Valor')
                                    ->prefix('$')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->live(onBlur: true)
                                    ->required(),
                                TextInput::make('numero_documento')
                                    ->label('N.º documento')
                                    ->maxLength(50),
                                TextInput::make('banco')
                                    ->label('Banco')
                                    ->maxLength(100),
                            ])
                            ->columns(4)
                            ->default([['forma_pago' => 'EFECTIVO', 'valor' => null]])
                            ->minItems(1)
                            ->addActionLabel('Agregar forma de pago')
                            ->live(),
                        TextEntry::make('cuadre')
                            ->label('Cuadre')
                            ->state(fn (Get $get): string => self::textoCuadre($get('valor'), $get('pagos'))),
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    public static function buscarContribuyentes(string $busqueda): array
    {
        return Contribuyente::query()
            ->whereIn('tipo_identificacion', PermisoFuncionamientoService::TIPOS_IDENTIFICACION_PERMITIDOS)
            ->where('estado', 'ACTIVO')
            ->where(function ($query) use ($busqueda): void {
                $query->where('identificacion', 'like', "%{$busqueda}%")
                    ->orWhere('razon_social', 'like', "%{$busqueda}%")
                    ->orWhere('id', is_numeric($busqueda) ? (int) $busqueda : 0);
            })
            ->orderBy('razon_social')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Contribuyente $contribuyente): array => [$contribuyente->getKey() => self::etiquetaContribuyente($contribuyente)])
            ->all();
    }

    public static function etiquetaContribuyente(?Contribuyente $contribuyente): ?string
    {
        if ($contribuyente === null) {
            return null;
        }

        $etiqueta = "#{$contribuyente->getKey()} · {$contribuyente->identificacion} · {$contribuyente->razon_social}";

        return filled($contribuyente->telefono) ? "{$etiqueta} · Tel. {$contribuyente->telefono}" : $etiqueta;
    }

    /**
     * @return array<int, string>
     */
    public static function establecimientosDe(mixed $contribuyenteId): array
    {
        if (blank($contribuyenteId)) {
            return [];
        }

        return Establecimiento::query()
            ->where('contribuyente_id', $contribuyenteId)
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get()
            ->mapWithKeys(fn (Establecimiento $establecimiento): array => [$establecimiento->getKey() => "#{$establecimiento->getKey()} · {$establecimiento->nombre}"])
            ->all();
    }

    /**
     * @param  array<array-key, array<string, mixed>>|null  $pagos
     */
    public static function textoCuadre(mixed $valor, ?array $pagos): string
    {
        $aCancelar = PermisoFuncionamientoService::aCentavosOCero($valor);
        $suma = PermisoFuncionamientoService::sumarPagosCentavos($pagos);
        $diferencia = $aCancelar - $suma;

        return sprintf(
            'Valor a cancelar: $%s · Suma de pagos: $%s · Diferencia: $%s%s',
            PermisoFuncionamientoService::aTexto($aCancelar),
            PermisoFuncionamientoService::aTexto($suma),
            PermisoFuncionamientoService::aTexto($diferencia),
            $diferencia === 0 ? ' ✔' : ' ✘ (debe ser $0.00)',
        );
    }
}
