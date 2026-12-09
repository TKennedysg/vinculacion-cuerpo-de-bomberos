<?php

namespace App\Filament\Resources\PermisosFuncionamiento\Pages;

use App\Filament\Resources\PermisosFuncionamiento\PermisoFuncionamientoResource;
use App\Models\PermisoFuncionamiento;
use App\Models\User;
use App\Services\PermisoFuncionamientoService;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * RF-30: emisión del permiso de funcionamiento.
 */
class CreatePermisoFuncionamiento extends CreateRecord
{
    protected static string $resource = PermisoFuncionamientoResource::class;

    protected static bool $canCreateAnother = false;

    protected ?string $heading = 'Emitir permiso de funcionamiento';

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        try {
            return app(PermisoFuncionamientoService::class)->emitir($data, $usuario);
        } catch (DomainException $excepcion) {
            Notification::make()
                ->danger()
                ->title('No se pudo emitir el permiso')
                ->body($excepcion->getMessage())
                ->persistent()
                ->send();

            $this->halt();
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        /** @var PermisoFuncionamiento $permiso */
        $permiso = $this->getRecord();
        $comprobante = $permiso->comprobante;
        $punto = $comprobante->puntoEmision;

        return "Permiso emitido: {$punto->establecimiento_codigo}-{$punto->punto_codigo}-{$comprobante->secuencial}";
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
