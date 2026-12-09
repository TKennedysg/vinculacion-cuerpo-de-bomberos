<?php

namespace App\Filament\Resources\ArqueosCaja\Tables;

use App\Models\ArqueoCaja;
use App\Services\ArqueoCajaService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ArqueosCajaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('usuario.nombres')
                    ->label('Recaudador')
                    ->searchable(),
                TextColumn::make('total_contado')
                    ->label('Contado')
                    ->money('USD'),
                TextColumn::make('total_sistema')
                    ->label('Efectivo del sistema')
                    ->money('USD'),
                TextColumn::make('diferencia')
                    ->label('Diferencia')
                    ->money('USD')
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        ArqueoCajaService::aCentavos($state) > 0 => 'warning',
                        ArqueoCajaService::aCentavos($state) < 0 => 'danger',
                        default => 'success',
                    })
                    ->description(fn (ArqueoCaja $record): string => match (true) {
                        ArqueoCajaService::aCentavos($record->diferencia) > 0 => 'Sobrante',
                        ArqueoCajaService::aCentavos($record->diferencia) < 0 => 'Faltante',
                        default => 'Cuadra',
                    }),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('rango_fechas')
                    ->label('Rango de fechas')
                    ->schema([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['desde'] ?? null, fn (Builder $q, string $desde): Builder => $q->whereDate('fecha', '>=', $desde))
                        ->when($data['hasta'] ?? null, fn (Builder $q, string $hasta): Builder => $q->whereDate('fecha', '<=', $hasta))),
            ])
            ->recordActions([
                Action::make('detalle')
                    ->label('Ver conteo')
                    ->icon(Heroicon::OutlinedEye)
                    ->modalHeading('Detalle del arqueo')
                    ->modalContent(fn (ArqueoCaja $record) => view('reportes.arqueo-detalle', ['arqueo' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ])
            ->toolbarActions([]);
    }
}
