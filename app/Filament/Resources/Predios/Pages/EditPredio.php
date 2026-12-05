<?php

namespace App\Filament\Resources\Predios\Pages;

use App\Filament\Resources\Predios\PredioResource;
use App\Models\Contribuyente;
use App\Models\Predio;
use App\Models\User;
use App\Services\TransferenciaPredioService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use LogicException;

class EditPredio extends EditRecord
{
    protected static string $resource = PredioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('transferir')
                ->label('Transferir dominio')
                ->icon('heroicon-o-arrow-right')
                ->color('warning')
                ->visible(fn (Predio $record): bool => $record->estado === 'ACTIVO')
                ->form([
                    Select::make('contribuyente_destino_id')
                        ->label('Nuevo contribuyente')
                        ->options(fn (Predio $record): array => Contribuyente::query()
                            ->where('estado', 'ACTIVO')
                            ->where('id', '!=', $record->contribuyente_id)
                            ->orderBy('razon_social')
                            ->get()
                            ->mapWithKeys(fn (Contribuyente $contribuyente): array => [
                                $contribuyente->getKey() => "{$contribuyente->razon_social} ({$contribuyente->identificacion})",
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                    Textarea::make('motivo')
                        ->label('Motivo de la transferencia')
                        ->required()
                        ->minLength(5)
                        ->maxLength(1000),
                ])
                ->action(function (Predio $record, array $data): void {
                    $usuario = auth()->user();

                    if (! $usuario instanceof User) {
                        throw new LogicException('Debe iniciar sesión para transferir un predio.');
                    }

                    app(TransferenciaPredioService::class)->transferir(
                        $record,
                        Contribuyente::query()->findOrFail($data['contribuyente_destino_id']),
                        $usuario,
                        $data['motivo'],
                    );

                    Notification::make()
                        ->title('Predio transferido correctamente')
                        ->success()
                        ->send();
                }),
            Action::make('anular')
                ->label('Anular predio')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (Predio $record): bool => $record->estado !== 'ANULADO')
                ->form([
                    Textarea::make('motivo')
                        ->label('Motivo de anulación')
                        ->required()
                        ->minLength(5)
                        ->maxLength(1000),
                ])
                ->action(function (Predio $record, array $data): void {
                    $observaciones = trim((string) $record->observaciones);
                    $registro = 'Anulado el '.now()->format('Y-m-d H:i').' — Motivo: '.$data['motivo'];

                    $record->update([
                        'estado' => 'ANULADO',
                        'observaciones' => $observaciones === '' ? $registro : "{$observaciones}\n{$registro}",
                    ]);

                    Notification::make()
                        ->title('Predio anulado correctamente')
                        ->success()
                        ->send();
                }),
        ];
    }
}
