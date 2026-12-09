<?php

namespace App\Filament\Resources\Comprobantes\Tables;

use App\Models\Comprobante;
use App\Models\PuntoEmision;
use App\Services\AnulacionService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class ComprobantesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('puntoEmision.establecimiento_codigo')
                    ->label('Establecimiento')
                    ->searchable(),
                TextColumn::make('puntoEmision.punto_codigo')
                    ->label('Punto de emisión')
                    ->searchable(),
                TextColumn::make('secuencial')
                    ->label('Secuencial')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('fecha_emision')
                    ->label('Fecha de emisión')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('valor_total')
                    ->label('Valor')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('contribuyente.razon_social')
                    ->label('Contribuyente')
                    ->searchable(),
                TextColumn::make('contribuyente.identificacion')
                    ->label('Identificación')
                    ->searchable(),
                TextColumn::make('claves_catastrales')
                    ->label('Clave catastral')
                    ->state(fn (Comprobante $record): string => self::clavesCatastrales($record))
                    ->wrap(),
                TextColumn::make('usuario.nombres')
                    ->label('Usuario'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'A' ? 'Activo' : 'Anulado')
                    ->color(fn (string $state): string => $state === 'A' ? 'success' : 'danger'),
            ])
            ->filters([
                Filter::make('serie_fecha')
                    ->label('Serie y fecha')
                    ->schema([
                        Select::make('punto_emision_id')
                            ->label('Punto de emisión')
                            ->options(fn (): array => self::opcionesPuntosEmision())
                            ->searchable(),
                        DatePicker::make('fecha_emision')
                            ->label('Fecha de emisión'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['punto_emision_id'] ?? null), fn (Builder $query): Builder => $query->where('punto_emision_id', $data['punto_emision_id']))
                        ->when(filled($data['fecha_emision'] ?? null), fn (Builder $query): Builder => $query->whereDate('fecha_emision', $data['fecha_emision']))),
                Filter::make('serie_secuencial')
                    ->label('Serie y secuencial')
                    ->schema([
                        Select::make('punto_emision_id')
                            ->label('Punto de emisión')
                            ->options(fn (): array => self::opcionesPuntosEmision())
                            ->searchable(),
                        TextInput::make('secuencial')
                            ->label('Secuencial')
                            ->maxLength(9),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['punto_emision_id'] ?? null), fn (Builder $query): Builder => $query->where('punto_emision_id', $data['punto_emision_id']))
                        ->when(filled($data['secuencial'] ?? null), fn (Builder $query): Builder => $query->where('secuencial', $data['secuencial']))),
                Filter::make('nombre_contribuyente')
                    ->label('Nombre del contribuyente')
                    ->schema([TextInput::make('nombre')->label('Nombre o razón social')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['nombre'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas('contribuyente', fn (Builder $contribuyentes): Builder => $contribuyentes->where('razon_social', 'like', '%'.$data['nombre'].'%')),
                    )),
                Filter::make('identificacion')
                    ->label('Identificación')
                    ->schema([TextInput::make('identificacion')->label('Cédula, RUC o pasaporte')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['identificacion'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas('contribuyente', fn (Builder $contribuyentes): Builder => $contribuyentes->where('identificacion', 'like', '%'.$data['identificacion'].'%')),
                    )),
                Filter::make('clave_catastral')
                    ->label('Clave catastral')
                    ->schema([TextInput::make('codigo_catastral')->label('Código catastral')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['codigo_catastral'] ?? null),
                        fn (Builder $query): Builder => $query->where(function (Builder $query) use ($data): void {
                            $query
                                ->whereHas('liquidaciones.predio', fn (Builder $predios): Builder => $predios->where('codigo_catastral', 'like', '%'.$data['codigo_catastral'].'%'))
                                ->orWhereHas('certificado.predios', fn (Builder $predios): Builder => $predios->where('codigo_catastral', 'like', '%'.$data['codigo_catastral'].'%'));
                        }),
                    )),
                Filter::make('rango_fechas')
                    ->label('Rango de fechas')
                    ->schema([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['desde'] ?? null), fn (Builder $query): Builder => $query->whereDate('fecha_emision', '>=', $data['desde']))
                        ->when(filled($data['hasta'] ?? null), fn (Builder $query): Builder => $query->whereDate('fecha_emision', '<=', $data['hasta']))),
                SelectFilter::make('punto_emision_id')
                    ->label('Punto de emisión')
                    ->options(fn (): array => self::opcionesPuntosEmision()),
            ])
            ->recordActions([
                Action::make('reimprimir')
                    ->label('Reimprimir')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (Comprobante $record): string => route('comprobantes.pdf', $record))
                    ->openUrlInNewTab(),
                Action::make('anular')
                    ->label('Anular')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->visible(fn (Comprobante $record): bool => auth()->user()?->can('anular', $record) ?? false)
                    ->modalHeading('Anular comprobante')
                    ->modalDescription('El comprobante cambiará a estado X y quedará registrado el motivo de anulación.')
                    ->modalSubmitActionLabel('Confirmar anulación')
                    ->schema([
                        Textarea::make('motivo')
                            ->label('Motivo de anulación')
                            ->rows(4)
                            ->maxLength(1000)
                            ->required(),
                    ])
                    ->action(function (Comprobante $record, array $data, AnulacionService $anulacionService): void {
                        Gate::authorize('anular', $record);
                        $anulacionService->anular($record, $data['motivo'], (int) auth()->id());

                        Notification::make()
                            ->title('Comprobante anulado')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([])
            ->defaultSort('fecha_emision', 'desc');
    }

    /**
     * @return array<int, string>
     */
    private static function opcionesPuntosEmision(): array
    {
        return PuntoEmision::query()
            ->orderBy('establecimiento_codigo')
            ->orderBy('punto_codigo')
            ->get()
            ->mapWithKeys(fn (PuntoEmision $puntoEmision): array => [
                $puntoEmision->id => sprintf(
                    '%s-%s',
                    str_pad($puntoEmision->establecimiento_codigo, 3, '0', STR_PAD_LEFT),
                    str_pad($puntoEmision->punto_codigo, 3, '0', STR_PAD_LEFT),
                ),
            ])
            ->all();
    }

    private static function clavesCatastrales(Comprobante $comprobante): string
    {
        $clavesPrediales = $comprobante->liquidaciones
            ->pluck('predio.codigo_catastral')
            ->filter();
        $clavesSolvencia = $comprobante->certificado?->predios
            ->pluck('codigo_catastral') ?? collect();

        return $clavesPrediales
            ->merge($clavesSolvencia)
            ->unique()
            ->implode(', ');
    }
}
