<?php

namespace App\Filament\Resources\ArqueosCaja\Pages;

use App\Filament\Resources\ArqueosCaja\ArqueoCajaResource;
use App\Models\User;
use App\Services\ArqueoCajaService;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * RF-39: registro del conteo físico de billetes y monedas.
 */
class CreateArqueoCaja extends CreateRecord
{
    protected static string $resource = ArqueoCajaResource::class;

    protected static bool $canCreateAnother = false;

    protected ?string $heading = 'Registrar arqueo de caja';

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $usuarioActual */
        $usuarioActual = auth()->user();

        // El recaudador solo cuadra su propia caja del día; el administrador puede elegir usuario y fecha.
        $recaudador = $usuarioActual->esAdministrador()
            ? (User::query()->find($data['usuario_id'] ?? null) ?? $usuarioActual)
            : $usuarioActual;
        $fecha = $usuarioActual->esAdministrador() && filled($data['fecha'] ?? null)
            ? (string) $data['fecha']
            : now()->toDateString();

        try {
            return app(ArqueoCajaService::class)->registrar($recaudador, $fecha, (array) ($data['cantidades'] ?? []), $usuarioActual);
        } catch (DomainException $excepcion) {
            Notification::make()
                ->danger()
                ->title('No se pudo registrar el arqueo')
                ->body($excepcion->getMessage())
                ->persistent()
                ->send();

            $this->halt();
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        $diferencia = ArqueoCajaService::aCentavos($this->getRecord()->getAttribute('diferencia'));

        return match (true) {
            $diferencia > 0 => 'Arqueo registrado con sobrante de $'.ArqueoCajaService::aTexto($diferencia),
            $diferencia < 0 => 'Arqueo registrado con faltante de $'.ArqueoCajaService::aTexto(-$diferencia),
            default => 'Arqueo registrado: la caja cuadra',
        };
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
