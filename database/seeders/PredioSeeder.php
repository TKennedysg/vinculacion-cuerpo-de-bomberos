<?php

namespace Database\Seeders;

use App\Models\Contribuyente;
use App\Models\Predio;
use Illuminate\Database\Seeder;

class PredioSeeder extends Seeder
{
    public function run(): void
    {
        $contribuyentes = Contribuyente::query()
            ->orderBy('id')
            ->get();

        for ($indice = 1; $indice <= 50; $indice++) {
            $contribuyente = $contribuyentes[($indice - 1) % $contribuyentes->count()];
            $estado = match ($indice) {
                48 => 'INACTIVO',
                49 => 'ANULADO',
                50 => 'TRANSFERIDO',
                default => 'ACTIVO',
            };

            Predio::query()->updateOrCreate(
                ['codigo_catastral' => '130900'.str_pad((string) $indice, 12, '0', STR_PAD_LEFT)],
                [
                    'contribuyente_id' => $contribuyente->getKey(),
                    'matricula' => 'MAT-'.str_pad((string) $indice, 5, '0', STR_PAD_LEFT),
                    'fecha_escritura' => now()->subYears(1 + ($indice % 20))->subDays($indice)->toDateString(),
                    'fecha_inicio_contribucion' => now()->subYears($indice % 10)->startOfYear()->toDateString(),
                    'zona' => ['URBANA', 'RESIDENCIAL', 'RURAL', 'INDUSTRIAL'][$indice % 4],
                    'ubicacion' => "Sector de prueba {$indice}, Montecristi",
                    'area_m2' => 100 + ($indice * 10),
                    'avaluo_actual' => 5000 + ($indice * 1250),
                    'observaciones' => 'Registro ficticio para pruebas del sistema.',
                    'estado' => $estado,
                ],
            );
        }
    }
}
