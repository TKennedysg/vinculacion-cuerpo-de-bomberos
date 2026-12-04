<?php

namespace App\Filament\Resources\PermisosFuncionamiento\Tables;

use App\Models\PermisoFuncionamiento;
use App\Models\PuntoEmision;
use App\Models\User;
use App\Services\AnulacionService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

/**
 * RF-33: historial de permisos de funcionamiento con filtros y estado A/X.
 */
class PermisosFuncionamientoTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('comprobante.id')
                    ->label('ID'),
                TextColumn::make('comprobante.puntoEmision.establecimiento_codigo')
                    ->label('Estab.'),
                TextColumn::make('comprobante.puntoEmision.punto_codigo')
                    ->label('Emisión'),
                TextColumn::make('comprobante.secuencial')
                    ->label('Secuencial')
                    ->searchable(),
                TextColumn::make('comprobante.fecha_emision')
                    ->label('Fecha')
                    ->date('d/m/Y'),
                TextColumn::make('comprobante.valor_total')
                    ->label('Valor')
                    ->money('USD'),
                TextColumn::make('comprobante.contribuyente.razon_social')
                    ->label('Contribuyente')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('comprobante.contribuyente.identificacion')
                    ->label('Identificación')
                    ->searchable(),
                TextColumn::make('establecimiento.nombre')
                    ->label('Establecimiento')
                    ->toggleable(),
                TextColumn::make('anio_desde')
                    ->label('Años')
                    ->formatStateUsing(fn (PermisoFuncionamiento $record): string => $record->anio_desde === $record->anio_hasta
                        ? (string) $record->anio_desde
                        : "{$record->anio_desde}–{$record->anio_hasta}")
                    ->toggleable(),
                TextColumn::make('comprobante.usuario.nombres')
                    ->label('USU.'),
                TextColumn::make('comprobante.estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'X' ? 'X · Anulado' : 'A · Activo')
                    ->color(fn (?string $state): string => $state === 'X' ? 'danger' : 'success'),
            ])
            ->filters([
                Filter::make('rango_fechas')
                    ->label('Rango de fechas')
                    ->schema([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->whereHas('comprobante', function (Builder $comprobante) use ($data): void {
                        $comprobante
                            ->when($data['desde'] ?? null, fn (Builder $q, string $desde): Builder => $q->whereDate('fecha_emision', '>=', $desde))
                            ->when($data['hasta'] ?? null, fn (Builder $q, string $hasta): Builder => $q->whereDate('fecha_emision', '<=', $hasta));
                    })),
                SelectFilter::make('punto_emision')
                    ->label('Establecimiento / punto de emisión')
                    ->options(fn (): array => PuntoEmision::query()
                        ->orderBy('establecimiento_codigo')
                        ->orderBy('punto_codigo')
                        ->get()
                        ->mapWithKeys(fn (PuntoEmision $punto): array => [$punto->getKey() => "{$punto->establecimiento_codigo}-{$punto->punto_codigo}"])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $puntoId): Builder => $q->whereHas('comprobante', fn (Builder $c): Builder => $c->where('punto_emision_id', $puntoId)),
                    )),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(['A' => 'A · Activo', 'X' => 'X · Anulado'])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, string $estado): Builder => $q->whereHas('comprobante', fn (Builder $c): Builder => $c->where('estado', $estado)),
                    )),
            ])
            ->recordActions([
                Action::make('anular')
                    ->label('Anular')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->visible(fn (PermisoFuncionamiento $record): bool => (bool) auth()->user()?->can('anular', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Anular permiso de funcionamiento')
                    ->modalDescription('El comprobante quedará en estado X (ANULADO). Esta acción no se puede deshacer.')
                    ->schema([
                        Textarea::make('motivo')
                            ->label('Motivo de la anulación')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (PermisoFuncionamiento $record, array $data): void {
                        /** @var User $usuario */
                        $usuario = auth()->user();

                        try {
                            app(AnulacionService::class)->anular($record->comprobante, $data['motivo'], (int) $usuario->getKey());
                        } catch (LogicException $excepcion) {
                            Notification::make()->danger()->title('No se pudo anular')->body($excepcion->getMessage())->send();

                            return;
                        }

                        Notification::make()->success()->title('Permiso anulado')->send();
                    }),
            ])
            ->toolbarActions([]);
    }
}
