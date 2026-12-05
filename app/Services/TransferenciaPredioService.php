<?php

namespace App\Services;

use App\Models\Contribuyente;
use App\Models\Predio;
use App\Models\PredioTransferencia;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class TransferenciaPredioService
{
    public function transferir(
        Predio $predio,
        Contribuyente $destino,
        User $usuario,
        string $motivo,
    ): Predio {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw new InvalidArgumentException('El motivo de la transferencia es obligatorio.');
        }

        return DB::transaction(function () use ($predio, $destino, $usuario, $motivo): Predio {
            /** @var Predio $predioBloqueado */
            $predioBloqueado = Predio::query()
                ->lockForUpdate()
                ->findOrFail($predio->getKey());

            if ($predioBloqueado->estado !== 'ACTIVO') {
                throw new LogicException('Solo se pueden transferir predios activos.');
            }

            if ((int) $predioBloqueado->contribuyente_id === (int) $destino->getKey()) {
                throw new InvalidArgumentException('El predio ya pertenece al contribuyente seleccionado.');
            }

            $origenId = (int) $predioBloqueado->contribuyente_id;

            PredioTransferencia::query()->create([
                'predio_id' => $predioBloqueado->getKey(),
                'contribuyente_origen_id' => $origenId,
                'contribuyente_destino_id' => $destino->getKey(),
                'fecha' => today(),
                'usuario_id' => $usuario->getKey(),
                'motivo' => $motivo,
            ]);

            $predioBloqueado->forceFill([
                'contribuyente_id' => $destino->getKey(),
                'estado' => 'ACTIVO',
            ])->save();

            return $predioBloqueado->refresh();
        });
    }
}
