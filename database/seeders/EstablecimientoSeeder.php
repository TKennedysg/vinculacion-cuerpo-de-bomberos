<?php

namespace Database\Seeders;

use App\Models\Contribuyente;
use App\Models\Establecimiento;
use Illuminate\Database\Seeder;

class EstablecimientoSeeder extends Seeder
{
    public function run(): void
    {
        $contribuyentes = Contribuyente::query()
            ->where('identificacion', 'like', '130000%')
            ->orderBy('id')
            ->limit(15)
            ->get();

        foreach ($contribuyentes as $indice => $contribuyente) {
            Establecimiento::query()->updateOrCreate(
                [
                    'contribuyente_id' => $contribuyente->getKey(),
                    'nombre' => 'ESTABLECIMIENTO DE PRUEBA '.($indice + 1),
                ],
                [
                    'tipo' => 'FIJO',
                    'direccion' => "Av. Principal de prueba N.° {$indice}",
                    'telefono' => '052400'.str_pad((string) ($indice + 1), 3, '0', STR_PAD_LEFT),
                    'observaciones' => 'Registro ficticio para pruebas del sistema.',
                    'estado' => $indice === 14 ? 'INACTIVO' : 'ACTIVO',
                ],
            );
        }
    }
}
